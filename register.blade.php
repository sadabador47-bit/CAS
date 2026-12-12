@extends('layouts.app')

@section('title', 'Create an Account (নতুন অ্যাকাউন্ট তৈরি করুন) — ' . \App\Models\Setting::get('site_name', 'CampusStore'))
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="max-w-md sm:max-w-lg md:max-w-xl mx-auto px-4 py-6 sm:py-12">
    <div class="bg-white p-5 sm:p-8 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-5 sm:space-y-6">
        
        <div class="text-center space-y-1">
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">Create an Account (নতুন অ্যাকাউন্ট)</h1>
            <p class="text-xs text-slate-500">Join {{ \App\Models\Setting::get('site_name', 'CampusStore') }} for fast ordering (সহজে অর্ডার করতে অ্যাকাউন্ট খুলুন)</p>
        </div>

        @if(session('url.intended') && str_contains(session('url.intended'), 'checkout'))
            <div class="p-3.5 rounded-2xl bg-blue-50 border border-blue-200 text-blue-950 text-xs flex items-center gap-2.5">
                <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                <div>
                    <span class="font-bold block">Checkout in Progress (অর্ডার সম্পন্ন করতে অ্যাকাউন্ট খুলুন)</span>
                    <span class="text-[11px] text-blue-800">Create your account to complete checkout. Your cart items are waiting for you!</span>
                </div>
            </div>
        @endif

        <a href="{{ route('register', ['restart' => 1]) }}" class="text-xs text-blue-700">← Change number / অন্যভাবে সাইনআপ করুন</a>

        <form action="{{ route('register') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">Full Name (আপনার পুরো নাম) *</label>
                <input type="text" name="name" value="{{ is_string($v = old('name', $googleSignup['name'] ?? '')) ? $v : '' }}" required placeholder="e.g. Tanvir Ahmed (যেমন: তানভীর আহমেদ)" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">Mobile Phone Number (মোবাইল নম্বর) *</label>
                <input type="tel" inputmode="tel" name="phone" value="{{ is_string($v = old('phone', session('signup_phone', ''))) ? $v : '' }}" required placeholder="017xxxxxxxx" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">Email Address (ইমেইল) <span class="text-slate-400 font-normal">(Optional / ঐচ্ছিক)</span></label>
                <input @readonly($googleSignup ?? false) type="email" name="email" value="{{ is_string($v = old('email', $googleSignup['email'] ?? '')) ? $v : '' }}" placeholder="yourname@gmail.com (optional)" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
            </div>

            @unless($googleSignup ?? false)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 items-start">
                <div class="space-y-1.5">
                    <label class="font-bold text-slate-700 block whitespace-nowrap">Password (পাসওয়ার্ড) *</label>
                    <input type="password" name="password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    <p class="text-[10px] text-slate-400">Min 8 characters (কমপক্ষে ৮ অক্ষর)</p>
                </div>

                <div class="space-y-1.5">
                    <label class="font-bold text-slate-700 block sm:whitespace-nowrap">Confirm Password (পুনরায় দিন) *</label>
                    <input type="password" name="password_confirmation" required placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            @endunless

            <div class="pt-2">
                <button type="submit" class="w-full py-3 px-6 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/30 transition cursor-pointer">
                    Create Account (অ্যাকাউন্ট তৈরি করুন)
                </button>
            </div>
        </form>

        <div class="text-center text-xs text-slate-500 pt-4 border-t border-slate-100">
            Already have an account? (আগে থেকেই অ্যাকাউন্ট আছে?)
            <a href="{{ route('login') }}" class="font-bold text-blue-700 hover:underline block sm:inline mt-1 sm:mt-0 sm:ml-1">
                Sign In (লগইন করুন)
            </a>
        </div>

    </div>
</div>
@endsection

