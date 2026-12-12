<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\BangladeshLocationService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function profile(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $addresses = $user->addresses()->get();
        $bdLocations = BangladeshLocationService::getDistrictUpazilaMap();
        $bdDistrictLabels = BangladeshLocationService::getDistrictBanglaMap();
        $bdUpazilaLabels = BangladeshLocationService::getUpazilaBanglaMap();

        return view('customer.profile', compact('user', 'addresses', 'bdLocations', 'bdDistrictLabels', 'bdUpazilaLabels'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $rawPhoneInput = $request->input('phone');
        $rawEmailInput = $request->input('email');
        $normalizedPhone = is_string($rawPhoneInput) ? PhoneNormalizer::normalize($rawPhoneInput) : $rawPhoneInput;
        $cleanedEmail = is_string($rawEmailInput) && trim($rawEmailInput) !== ''
            ? Str::lower(trim($rawEmailInput))
            : ($request->filled('email') ? $rawEmailInput : null);

        $request->merge([
            'phone' => $normalizedPhone,
            'email' => $cleanedEmail,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'min:10',
                'max:20',
                Rule::unique('users', 'phone')->ignore($user->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (!is_string($value)) {
                        return;
                    }
                    $candidates = PhoneNormalizer::candidates($value);
                    if (!empty($candidates) && User::whereIn('phone', $candidates)->where('id', '!=', $user->id)->exists()) {
                        $fail('The phone number has already been taken.');
                    }
                },
            ],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile details updated successfully.');
    }

    protected function validateAddressInput(Request $request): array
    {
        $rawPhone = $request->input('phone');
        $rawEmail = $request->input('email');

        $request->merge([
            'phone' => is_string($rawPhone) ? (PhoneNormalizer::normalize($rawPhone) ?: trim($rawPhone)) : $rawPhone,
            'email' => is_string($rawEmail) && trim($rawEmail) !== '' ? Str::lower(trim($rawEmail)) : null,
        ]);

        $districtInput = is_string($request->input('district')) ? trim($request->input('district')) : '';
        $validDistricts = BangladeshLocationService::getDistricts();
        $validUpazilas = in_array($districtInput, $validDistricts, true)
            ? BangladeshLocationService::getUpazilasByDistrict($districtInput)
            : [];

        return $request->validate([
            'label' => 'required|string|max:40',
            'recipient_name' => 'required|string|max:255',
            'phone' => 'required|string|min:10|max:30',
            'email' => 'nullable|email|max:255',
            'district' => ['required', 'string', 'max:100', Rule::in($validDistricts)],
            'upazila' => ['required', 'string', 'max:100', Rule::in($validUpazilas)],
            'address' => 'required|string|max:1000',
            'is_default' => 'nullable|boolean',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAddressPayload(UserAddress $addr): array
    {
        return [
            'id' => $addr->id,
            'label' => $addr->label ?: 'Home',
            'customer_name' => $addr->recipient_name,
            'customer_phone' => $addr->phone,
            'customer_email' => $addr->email ?? '',
            'shipping_district' => $addr->district,
            'shipping_upazila' => $addr->upazila,
            'shipping_address' => $addr->address,
            'is_default' => (bool) $addr->is_default,
        ];
    }

    public function storeAddress(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->addresses()->count() >= 25) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Maximum limit of 25 saved addresses reached. Please remove an old address first.',
                ], 422);
            }
            return back()->with('error', 'Maximum limit of 25 saved addresses reached. Please remove an old address first.');
        }

        $validated = $this->validateAddressInput($request);
        $createdAddress = null;

        DB::transaction(function () use ($user, $validated, $request, &$createdAddress) {
            $makeDefault = $request->boolean('is_default') || $user->addresses()->count() === 0;

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $address = $user->addresses()->create([
                'label' => trim($validated['label']) ?: 'Home',
                'recipient_name' => trim($validated['recipient_name']),
                'phone' => trim($validated['phone']),
                'email' => $validated['email'] ?? null,
                'district' => trim($validated['district']),
                'upazila' => trim($validated['upazila']),
                'address' => trim($validated['address']),
                'is_default' => $makeDefault,
            ]);

            if ($makeDefault) {
                $user->syncLegacyAddressFrom($address);
            }

            $createdAddress = $address;
        });

        if ($request->expectsJson()) {
            $addresses = $user->addresses()->get()
                ->map(fn (UserAddress $a): array => $this->formatAddressPayload($a))
                ->values()
                ->all();

            return response()->json([
                'ok' => true,
                'message' => 'Shipping address saved to your profile.',
                'address' => $createdAddress ? $this->formatAddressPayload($createdAddress->fresh()) : null,
                'addresses' => $addresses,
            ], 201);
        }

        return back()->with('success', 'Shipping address saved to your profile.');
    }

    public function updateAddress(Request $request, UserAddress $address): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless((int) $address->user_id === (int) $user->id, 403);

        $validated = $this->validateAddressInput($request);

        DB::transaction(function () use ($user, $address, $validated, $request) {
            $makeDefault = $request->boolean('is_default') || $address->is_default;

            if ($makeDefault) {
                $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update([
                'label' => trim($validated['label']) ?: 'Home',
                'recipient_name' => trim($validated['recipient_name']),
                'phone' => trim($validated['phone']),
                'email' => $validated['email'] ?? null,
                'district' => trim($validated['district']),
                'upazila' => trim($validated['upazila']),
                'address' => trim($validated['address']),
                'is_default' => $makeDefault,
            ]);

            if ($address->is_default) {
                $user->syncLegacyAddressFrom($address);
            }
        });

        if ($request->expectsJson()) {
            $addresses = $user->addresses()->get()
                ->map(fn (UserAddress $a): array => $this->formatAddressPayload($a))
                ->values()
                ->all();

            return response()->json([
                'ok' => true,
                'message' => 'Shipping address updated successfully.',
                'address' => $this->formatAddressPayload($address->fresh()),
                'addresses' => $addresses,
            ]);
        }

        return back()->with('success', 'Shipping address updated successfully.');
    }

    public function destroyAddress(Request $request, UserAddress $address): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless((int) $address->user_id === (int) $user->id, 403);
        $deletedId = $address->id;

        DB::transaction(function () use ($user, $address, $deletedId) {
            $wasDefault = (bool) $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $nextDefault = $user->addresses()->latest('id')->first();
                if ($nextDefault) {
                    $nextDefault->update(['is_default' => true]);
                    $user->syncLegacyAddressFrom($nextDefault);
                } else {
                    $user->clearLegacyAddress();
                }
            } elseif ($user->addresses()->count() === 0) {
                $user->clearLegacyAddress();
            }

            $cart = $user->cart()->first();
            if ($cart) {
                $snapshotAddrId = is_array($cart->shipping_snapshot)
                    ? (int) ($cart->shipping_snapshot['address_id'] ?? 0)
                    : 0;

                if ((int) $cart->shipping_address_id === (int) $deletedId || $snapshotAddrId === (int) $deletedId) {
                    $cart->shipping_address_id = null;
                    $cart->shipping_snapshot = null;
                    $cart->save();
                }
            }
        });

        if ($request->expectsJson()) {
            $addresses = $user->addresses()->get()
                ->map(fn (UserAddress $a): array => $this->formatAddressPayload($a))
                ->values()
                ->all();

            return response()->json([
                'ok' => true,
                'message' => 'Shipping address removed.',
                'deleted_id' => $deletedId,
                'addresses' => $addresses,
            ]);
        }

        return back()->with('success', 'Shipping address removed.');
    }

    public function setDefaultAddress(UserAddress $address): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless((int) $address->user_id === (int) $user->id, 403);

        DB::transaction(function () use ($user, $address) {
            $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
            $user->syncLegacyAddressFrom($address);
        });

        return back()->with('success', 'Default shipping address updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill([
            'password' => Hash::make($request->input('password')),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('success', 'Password changed successfully.');
    }
}
