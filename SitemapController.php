<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Product;
use App\Models\Setting;
use App\Support\UrlSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SitemapController extends Controller
{
    public const VERSION_KEY = 'sitemap_xml_version';

    public static function clearCache(): void
    {
        Cache::forever(self::VERSION_KEY, (string) Str::uuid());
    }

    public function index(Request $request): Response
    {
        $version = (string) Cache::get(self::VERSION_KEY, '1');
        $cacheKey = 'sitemap_xml_' . $version . '_' . md5($request->getSchemeAndHttpHost());

        $xml = Cache::remember($cacheKey, now()->addHours(6), fn () => $this->buildSitemapXml());

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /track-order',
            'Disallow: /orders/',
            '',
            'Sitemap: ' . route('sitemap'),
        ];

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function buildSitemapXml(): string
    {
        $escape = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $seen = [];
        $entries = [];

        $addEntry = static function (
            string $loc,
            ?string $lastmod = null,
            string $changefreq = 'weekly',
            string $priority = '0.5',
            array $images = []
        ) use (&$seen, &$entries, $escape): void {
            $loc = trim($loc);
            if ($loc === '' || isset($seen[$loc])) {
                return;
            }
            $seen[$loc] = true;

            $xml = "  <url>\n";
            $xml .= '    <loc>' . $escape($loc) . "</loc>\n";
            if ($lastmod !== null && $lastmod !== '') {
                $xml .= '    <lastmod>' . $escape($lastmod) . "</lastmod>\n";
            }
            $xml .= '    <changefreq>' . $escape($changefreq) . "</changefreq>\n";
            $xml .= '    <priority>' . $escape($priority) . "</priority>\n";

            foreach ($images as $img) {
                $imgLoc = trim((string) ($img['loc'] ?? ''));
                if ($imgLoc === '') {
                    continue;
                }
                $xml .= "    <image:image>\n";
                $xml .= '      <image:loc>' . $escape($imgLoc) . "</image:loc>\n";
                $imgTitle = trim((string) ($img['title'] ?? ''));
                if ($imgTitle !== '') {
                    $xml .= '      <image:title>' . $escape($imgTitle) . "</image:title>\n";
                }
                $xml .= "    </image:image>\n";
            }

            $xml .= '  </url>';
            $entries[] = $xml;
        };

        $latestProductUpdatedAt = Product::query()->active()->max('updated_at');
        $latestCategoryUpdatedAt = Category::query()->where('is_active', true)->max('updated_at');

        $homeLastmod = $this->maxAtomDate([$latestProductUpdatedAt, $latestCategoryUpdatedAt]) ?? now()->toAtomString();
        $catalogLastmod = $this->toAtomDate($latestProductUpdatedAt) ?? now()->toAtomString();

        // Core static & informational URLs
        $addEntry(route('home'), $homeLastmod, 'daily', '1.0');
        $addEntry(route('products.index'), $catalogLastmod, 'daily', '0.9');

        $aboutLastmod = $this->toAtomDate(Setting::query()->where('key', 'like', 'about_%')->max('updated_at'));
        $addEntry(route('pages.about'), $aboutLastmod, 'monthly', '0.6');

        $returnPolicyLastmod = $this->toAtomDate(Setting::query()->where('key', 'like', 'return_policy_%')->max('updated_at'));
        $addEntry(route('pages.return-policy'), $returnPolicyLastmod, 'monthly', '0.5');

        $termsLastmod = $this->toAtomDate(Setting::query()->where('key', 'like', 'terms_%')->max('updated_at'));
        $addEntry(route('pages.terms'), $termsLastmod, 'monthly', '0.5');

        $faqLastmod = $this->toAtomDate(Faq::query()->active()->max('updated_at'));
        $addEntry(route('pages.faq'), $faqLastmod, 'weekly', '0.6');

        // Active Categories (all depths)
        $categories = Category::query()
            ->where('is_active', true)
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'slug', 'updated_at']);

        foreach ($categories as $category) {
            $addEntry(
                route('products.index', ['category' => $category->slug]),
                $category->updated_at?->toAtomString(),
                'weekly',
                $category->parent_id === null ? '0.8' : '0.7'
            );
        }

        // Active Products + up to 3 valid product images
        $products = Product::query()
            ->active()
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->with(['images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('display_order')->orderBy('id')])
            ->orderByDesc('updated_at')
            ->get(['id', 'name', 'edition', 'slug', 'updated_at']);

        foreach ($products as $product) {
            $imageTitle = $product->name . (!empty($product->edition) ? ' (' . $product->edition . ')' : '');
            $images = [];

            foreach ($product->images as $img) {
                $path = trim((string) ($img->image_path ?? ''));
                if ($path === '') {
                    continue;
                }

                $resolvedUrl = null;
                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    $resolvedUrl = UrlSanitizer::sanitize($path);
                } elseif (file_exists(public_path('storage/' . $path))) {
                    $resolvedUrl = asset('storage/' . $path);
                }

                if ($resolvedUrl !== null) {
                    $images[] = [
                        'loc' => $resolvedUrl,
                        'title' => $imageTitle,
                    ];
                }

                if (count($images) >= 3) {
                    break;
                }
            }

            $addEntry(
                route('products.show', $product->slug),
                $product->updated_at?->toAtomString(),
                'weekly',
                '0.9',
                $images
            );
        }

        // Active Book Authors
        $authors = Product::query()
            ->active()
            ->where('is_book', true)
            ->whereNotNull('author')
            ->where('author', '!=', '')
            ->selectRaw('author, MAX(updated_at) as lastmod')
            ->groupBy('author')
            ->get();

        foreach ($authors as $row) {
            $val = trim((string) $row->author);
            if ($val !== '') {
                $addEntry(
                    route('products.index', ['author' => $val]),
                    $this->toAtomDate($row->lastmod),
                    'weekly',
                    '0.6'
                );
            }
        }

        // Active Book Publishers
        $publishers = Product::query()
            ->active()
            ->where('is_book', true)
            ->whereNotNull('publisher')
            ->where('publisher', '!=', '')
            ->selectRaw('publisher, MAX(updated_at) as lastmod')
            ->groupBy('publisher')
            ->get();

        foreach ($publishers as $row) {
            $val = trim((string) $row->publisher);
            if ($val !== '') {
                $addEntry(
                    route('products.index', ['publisher' => $val]),
                    $this->toAtomDate($row->lastmod),
                    'weekly',
                    '0.6'
                );
            }
        }

        // Active Non-Book Brands
        $brands = Product::query()
            ->active()
            ->where('is_book', false)
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->selectRaw('brand, MAX(updated_at) as lastmod')
            ->groupBy('brand')
            ->get();

        foreach ($brands as $row) {
            $val = trim((string) $row->brand);
            if ($val !== '') {
                $addEntry(
                    route('products.index', ['brand' => $val]),
                    $this->toAtomDate($row->lastmod),
                    'weekly',
                    '0.6'
                );
            }
        }

        $body = implode("\n", $entries);

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n"
            . $body . ($body !== '' ? "\n" : '')
            . "</urlset>\n";
    }

    private function toAtomDate(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->toAtomString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function maxAtomDate(array $values): ?string
    {
        $max = null;
        foreach ($values as $value) {
            if (empty($value)) {
                continue;
            }
            try {
                $dt = Carbon::parse($value);
                if ($max === null || $dt->gt($max)) {
                    $max = $dt;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return $max?->toAtomString();
    }
}
