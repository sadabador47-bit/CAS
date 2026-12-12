@extends('layouts.app')

@section('title', 'Sign In (লগইন করুন) — ' . \App\Models\Setting::get('site_name', 'CampusStore'))
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="max-w-md sm:max-w-lg mx-auto px-4 py-8 sm:py-16">
    <div class="bg-white p-5 sm:p-8 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-5 sm:space-y-6">
        
        <div class="text-center space-y-1">
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">Sign In (লগইন করুন)</h1>
            <p class="text-xs text-slate-500">Access your orders and track deliveries (আপনার অর্ডার দেখুন ও ডেলিভারি ট্র্যাক করুন)</p>
        </div>

        @if(session('url.intended') && str_contains(session('url.intended'), 'checkout'))
            <div class="p-3.5 rounded-2xl bg-blue-50 border border-blue-200 text-blue-950 text-xs flex items-center gap-2.5">
                <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                <div>
                    <span class="font-bold block">Checkout in Progress (অর্ডার সম্পন্ন করতে লগইন করুন)</span>
                    <span class="text-[11px] text-blue-800">Please sign in or <a href="{{ route('register') }}" class="font-extrabold text-blue-700 underline">create an account (নতুন অ্যাকাউন্ট খুলুন)</a> to place your order. Your cart items are saved!</span>
                </div>
            </div>
        @endif

        @if(config('services.google.client_id') && config('services.google.client_secret'))
            <a href="{{ route('google.redirect') }}" class="block text-center border border-slate-300 rounded-xl py-3 font-bold">Continue with Google</a>
        @endif

        <form action="{{ route('login') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">Mobile Phone Number (মোবাইল নম্বর) *</label>
                <input type="tel" inputmode="tel" name="phone" value="{{ is_string($v = old('phone')) ? $v : '' }}" required autofocus placeholder="017xxxxxxxx" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                <p class="text-[11px] text-slate-400">Enter your registered mobile number (আপনার নিবন্ধিত মোবাইল নম্বর দিন)</p>
            </div>

            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">Password (পাসওয়ার্ড) *</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex items-center justify-between gap-2 pt-1 flex-wrap">
                <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                    <input type="checkbox" name="remember" class="rounded text-blue-600 focus:ring-blue-500">
                    <span>Remember me (মনে রাখুন)</span>
                </label>
                <a href="{{ route('password.request') }}" class="font-semibold text-blue-700 hover:underline">
                    Forgot Password? (পাসওয়ার্ড ভুলে গেছেন?)
                </a>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-3 px-6 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/30 transition cursor-pointer">
                    Sign In (লগইন করুন)
                </button>
            </div>
        </form>

        <div class="text-center text-xs text-slate-500 pt-4 border-t border-slate-100">
            Don't have an account yet? (অ্যাকাউন্ট নেই?)
            <a href="{{ route('register') }}" class="font-bold text-blue-700 hover:underline block sm:inline mt-1 sm:mt-0 sm:ml-1">
                Create an account (নতুন অ্যাকাউন্ট তৈরি করুন)
            </a>
        </div>

    </div>
</div>
@endsection

