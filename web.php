<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\StockRequestController as AdminStockRequestController;
use App\Http\Controllers\Customer\AccountController as CustomerAccountController;
use App\Http\Controllers\Customer\CustomerOrderController as CustomerOrderController;
use App\Http\Controllers\Front\AuthController as FrontAuthController;
use App\Http\Controllers\Front\CartController;
use App\Http\Controllers\Front\CheckoutController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\OrderPaymentProofController;
use App\Http\Controllers\Front\OrderTrackingController;
use App\Http\Controllers\Front\PageController as FrontPageController;
use App\Http\Controllers\Front\PasswordResetController;
use App\Http\Controllers\Front\ProductCatalogController;
use App\Http\Controllers\Front\ProductReviewController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\StockRequestController as FrontStockRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Storefront Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap');

Route::get('/robots.txt', [SitemapController::class, 'robots'])
    ->name('robots');

Route::get('/products', [ProductCatalogController::class, 'index'])
    ->middleware('throttle:120,1,catalog')
    ->name('products.index');

Route::get(
    '/products/categories/{category}/children',
    [ProductCatalogController::class, 'categoryChildren']
)
    ->whereNumber('category')
    ->middleware('throttle:120,1,catalog')
    ->name('products.category-children');

Route::get('/products/{slug}', [ProductCatalogController::class, 'show'])
    ->name('products.show');

// Product reviews
Route::post(
    '/products/{product}/reviews',
    [ProductReviewController::class, 'store']
)
    ->whereNumber('product')
    ->middleware(['auth', 'active', 'throttle:6,1,product_review'])
    ->name('product-reviews.store');

Route::get(
    '/product-reviews/{review}/photos/{index}',
    [ProductReviewController::class, 'photo']
)
    ->whereNumber('review')
    ->where('index', '[0-2]')
    ->name('product-reviews.photo');

// Cart
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');

Route::post('/cart/add', [CartController::class, 'add'])
    ->middleware('throttle:60,1,cart')
    ->name('cart.add');

Route::post('/cart/update/{cartKey}', [CartController::class, 'update'])
    ->middleware('throttle:60,1,cart')
    ->name('cart.update');

Route::post('/cart/remove/{cartKey}', [CartController::class, 'remove'])
    ->middleware('throttle:60,1,cart')
    ->name('cart.remove');

Route::post('/cart/clear', [CartController::class, 'clear'])
    ->middleware('throttle:60,1,cart')
    ->name('cart.clear');

Route::post('/cart/apply-coupon', [CartController::class, 'applyCoupon'])
    ->middleware('throttle:15,1,coupon')
    ->name('cart.coupon.apply');

Route::post('/cart/remove-coupon', [CartController::class, 'removeCoupon'])
    ->middleware('throttle:60,1,cart')
    ->name('cart.coupon.remove');

Route::post('/cart/shipping-address', [CartController::class, 'saveShippingAddress'])
    ->middleware('throttle:60,1,cart')
    ->name('cart.shipping.save');

// Checkout and order payment proof
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])
        ->name('checkout.index');

    Route::post('/checkout', [CheckoutController::class, 'process'])
        ->middleware('throttle:10,1,checkout')
        ->name('checkout.process');

    Route::get('/checkout/success/{orderNumber}', [CheckoutController::class, 'success'])
        ->name('checkout.success');

    Route::get(
        '/orders/{orderNumber}/payment-proof',
        [OrderPaymentProofController::class, 'show']
    )->name('orders.payment-proof');
});

// Order tracking
Route::get('/track-order', [OrderTrackingController::class, 'index'])
    ->name('order.track');

// Informational pages
Route::get('/about-us', [FrontPageController::class, 'about'])
    ->name('pages.about');

Route::get('/return-policy', [FrontPageController::class, 'returnPolicy'])
    ->name('pages.return-policy');

Route::get('/terms', [FrontPageController::class, 'terms'])
    ->name('pages.terms');

Route::get('/faq', [FrontPageController::class, 'faq'])
    ->name('pages.faq');

// Restock requests
Route::post('/stock-requests', [FrontStockRequestController::class, 'store'])
    ->middleware('throttle:15,1,stock_request')
    ->name('stock-requests.store');

/*
|--------------------------------------------------------------------------
| Customer Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [FrontAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [FrontAuthController::class, 'login'])
        ->middleware('throttle:30,1,customer_login');

    Route::get('/register', [FrontAuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [FrontAuthController::class, 'register'])
        ->middleware('throttle:30,1,customer_register');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1,password_email')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:10,1,password_reset')
        ->name('password.update');
});

Route::post('/logout', [FrontAuthController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

/*
|--------------------------------------------------------------------------
| Customer Account Portal
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])
    ->prefix('account')
    ->name('customer.')
    ->group(function () {
        Route::get('/orders', [CustomerOrderController::class, 'index'])
            ->name('orders');

        Route::get('/orders/{orderNumber}', [CustomerOrderController::class, 'show'])
            ->name('orders.show');

        Route::get('/profile', [CustomerAccountController::class, 'profile'])
            ->name('profile');

        Route::post('/profile', [CustomerAccountController::class, 'updateProfile'])
            ->name('profile.update');

        Route::post('/addresses', [CustomerAccountController::class, 'storeAddress'])
            ->name('addresses.store');

        Route::put('/addresses/{address}', [CustomerAccountController::class, 'updateAddress'])
            ->name('addresses.update');

        Route::delete('/addresses/{address}', [CustomerAccountController::class, 'destroyAddress'])
            ->name('addresses.destroy');

        Route::post(
            '/addresses/{address}/default',
            [CustomerAccountController::class, 'setDefaultAddress']
        )->name('addresses.default');

        Route::post('/password', [CustomerAccountController::class, 'updatePassword'])
            ->middleware('throttle:10,1,customer_password')
            ->name('password.update');
    });

/*
|--------------------------------------------------------------------------
| Admin Authentication and Control Panel
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:15,1,admin_login');

    Route::get('/forgot-password', [PasswordResetController::class, 'showAdminForgotForm'])
        ->middleware('guest')
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware(['guest', 'throttle:5,1,password_email'])
        ->name('password.email');

    Route::post('/logout', [AdminAuthController::class, 'logout'])
        ->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'));

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        // Categories
        Route::resource('categories', AdminCategoryController::class);

        // Products
        Route::resource('products', AdminProductController::class);

        Route::delete('products/images/{id}', [AdminProductController::class, 'deleteImage'])
            ->whereNumber('id')
            ->name('products.image.delete');

        // Stock requests
        Route::get('stock-requests', [AdminStockRequestController::class, 'index'])
            ->name('stock-requests.index');

        Route::patch(
            'stock-requests/{stockRequest}/status',
            [AdminStockRequestController::class, 'updateStatus']
        )->name('stock-requests.status');

        Route::post(
            'stock-requests/product/{product}/mark-restocked',
            [AdminStockRequestController::class, 'markProductRestocked']
        )->name('stock-requests.mark-product-restocked');

        Route::delete(
            'stock-requests/{stockRequest}',
            [AdminStockRequestController::class, 'destroy']
        )->name('stock-requests.destroy');

        // Orders
        Route::get('orders', [AdminOrderController::class, 'index'])
            ->name('orders.index');

        Route::get('orders/search-products', [AdminOrderController::class, 'searchProducts'])
            ->middleware('throttle:60,1,admin_order_search')
            ->name('orders.products.search');

        Route::get('orders/{order}', [AdminOrderController::class, 'show'])
            ->name('orders.show');

        Route::post('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])
            ->name('orders.status');

        Route::post('orders/{order}/items', [AdminOrderController::class, 'addItem'])
            ->name('orders.items.add');

        Route::patch(
            'orders/{order}/items/{item}',
            [AdminOrderController::class, 'updateItem']
        )->name('orders.items.update');

        Route::delete(
            'orders/{order}/items/{item}',
            [AdminOrderController::class, 'removeItem']
        )->name('orders.items.remove');

        Route::patch(
            'orders/{order}/destination',
            [AdminOrderController::class, 'updateDestination']
        )->name('orders.destination.update');

        Route::get('orders/{order}/invoice', [AdminOrderController::class, 'invoice'])
            ->name('orders.invoice');

        // Customers
        Route::get('customers', [AdminCustomerController::class, 'index'])
            ->name('customers.index');

        Route::get('customers/{customer}', [AdminCustomerController::class, 'show'])
            ->name('customers.show');

        Route::post('customers/{customer}/toggle', [AdminCustomerController::class, 'toggleStatus'])
            ->name('customers.toggle');

        Route::post(
            'customers/{customer}/reset-link',
            [AdminCustomerController::class, 'generateResetLink']
        )
            ->middleware('throttle:10,1,admin_reset_link')
            ->name('customers.reset-link');

        // Coupons
        Route::resource('coupons', AdminCouponController::class)
            ->except(['show']);

        // Banners
        Route::resource('banners', AdminBannerController::class)
            ->except(['show']);

        // Informational pages
        Route::get('pages', [AdminPageController::class, 'index'])
            ->name('pages.index');

        Route::post('pages/about', [AdminPageController::class, 'updateAbout'])
            ->name('pages.about.update');

        Route::post('pages/return-policy', [AdminPageController::class, 'updateReturnPolicy'])
            ->name('pages.return-policy.update');

        Route::post('pages/terms', [AdminPageController::class, 'updateTerms'])
            ->name('pages.terms.update');

        Route::post('pages/faq-header', [AdminPageController::class, 'updateFaqHeader'])
            ->name('pages.faq-header.update');

        Route::post('pages/faqs', [AdminPageController::class, 'storeFaq'])
            ->name('faqs.store');

        Route::put('pages/faqs/{faq}', [AdminPageController::class, 'updateFaq'])
            ->name('faqs.update');

        Route::delete('pages/faqs/{faq}', [AdminPageController::class, 'destroyFaq'])
            ->name('faqs.destroy');

        Route::post('pages/faqs/seed-defaults', [AdminPageController::class, 'seedDefaultFaqs'])
            ->name('faqs.seed');

        // Settings
        Route::get('settings', [AdminSettingController::class, 'index'])
            ->name('settings.index');

        Route::post('settings', [AdminSettingController::class, 'update'])
            ->name('settings.update');

        // Admin profile and security
        Route::get('profile', [AdminProfileController::class, 'edit'])
            ->name('profile');

        Route::put('profile', [AdminProfileController::class, 'updateProfile'])
            ->name('profile.update');

        Route::put('profile/password', [AdminProfileController::class, 'updatePassword'])
            ->middleware('throttle:10,1,admin_password')
            ->name('profile.password');
    });
});
Route::middleware('guest')->group(function () {
    Route::post('/signup/start', [\App\Http\Controllers\Front\SignupController::class, 'start'])
        ->middleware('throttle:10,1')->name('signup.start');
    Route::get('/auth/google', [\App\Http\Controllers\Front\SignupController::class, 'google'])
        ->middleware('throttle:20,1')->name('google.redirect');
    Route::get('/auth/google/callback', [\App\Http\Controllers\Front\SignupController::class, 'callback'])
        ->middleware('throttle:20,1')->name('google.callback');
});

