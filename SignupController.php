<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CartService;
use App\Support\PhoneNormalizer;
use App\Support\GoogleAvatar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SignupController extends Controller
{
    public function start(Request $request)
    {
        $data = $request->validate([
            'phone' => 'required|string|max:30',
            'terms' => 'accepted',
        ]);
        $phone = PhoneNormalizer::normalize($data['phone']);
        if (!preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
            return back()->withErrors(['phone' => 'সঠিক ১১ সংখ্যার বাংলাদেশি মোবাইল নম্বর দিন।'])
                ->withInput($request->only('phone'));
        }
        $request->session()->forget('google_signup');
        $request->session()->put('signup_phone', $phone);
        return redirect()->route('register');
    }

    public function google(Request $request)
    {
        if (!config('services.google.client_id') || !config('services.google.client_secret')) {
            return redirect()->route('register')->with('error', 'Google sign-in is not configured yet.');
        }
        $request->session()->forget('google_signup');
        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request, CartService $cartService)
    {
        if ($request->has('error')) {
            return redirect()->route('register')->with('error', 'Google sign-in was cancelled.');
        }
        try {
            // Keep Socialite state verification enabled.
            $identity = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('register')->with('error', 'Google sign-in failed. Please try again.');
        }
        $verified = $identity->user['email_verified'] ?? $identity->user['verified_email'] ?? false;
        $email = Str::lower(trim((string) $identity->getEmail()));
        $googleId = (string) $identity->getId();
        if (!in_array($verified, [true, 'true', 1, '1'], true)
            || !$googleId || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('register')->with('error', 'A verified Google email is required.');
        }
        $avatarUrl = GoogleAvatar::url($identity->getAvatar());
        $user = User::where('google_id', $googleId)->first();
        if ($user) {
            if (!$user->is_active || $user->isAdmin()) {
                return redirect()->route('login')->with('error', 'Please use your account sign-in or contact support.');
            }
            // Refresh only after verifying the linked account is allowed to sign in.
            if ($user->google_avatar_url !== $avatarUrl) {
                $user->google_avatar_url = $avatarUrl;
                $user->save();
            }
            $guestToken = $cartService->getGuestToken();
            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->forget(['google_signup', 'signup_phone']);
            $cartService->mergeGuestCartIntoUser($user->id, $guestToken);
            return redirect()->intended(route('customer.orders'));
        }
        // Never attach an external identity to an existing account by email alone.
        if (User::where('email', $email)->exists()) {
            return redirect()->route('login')->with('error',
                'This email already has an account. Please sign in with your existing password.');
        }
        $request->session()->regenerate();
        $request->session()->put('google_signup', [
            'id' => $googleId,
            'name' => trim((string) $identity->getName()) ?: Str::before($email, '@'),
            'email' => $email,
            'avatar_url' => $avatarUrl,
            'expires_at' => time() + 600,
        ]);
        return redirect()->route('register');
    }
}

