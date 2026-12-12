@extends('layouts.app')

@section('title', 'Forgot Password (পাসওয়ার্ড পুনরুদ্ধার) — ' . \App\Models\Setting::get('site_name', 'CampusStore'))
@section('meta_robots', 'noindex, nofollow')

@section('content')
@php
    $waDigits = \App\Models\Setting::whatsappSupportDigits();
    $rawSessionId = session('reset_identifier');
    $rawOldId = old('identifier');
    $prefilledId = is_string($rawSessionId) ? $rawSessionId : (is_string($rawOldId) ? $rawOldId : '');
    $waMessage = rawurlencode('Assalamu Alaikum, I forgot my CampusStore password. My registered phone/email is: ' . ($prefilledId !== '' ? $prefilledId : '[Enter phone]'));
@endphp

<div class="max-w-md sm:max-w-lg mx-auto px-4 py-8 sm:py-14">
    <div class="bg-white p-5 sm:p-8 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-5 sm:space-y-6">

        <div class="text-center space-y-1.5">
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">Forgot Password? (পাসওয়ার্ড ভুলে গেছেন?)</h1>
            <p class="text-xs text-slate-500 leading-relaxed">
                Enter your registered email or mobile number to get a reset link (আপনার নিবন্ধিত ইমেইল বা মোবাইল নম্বর দিন)
            </p>
        </div>

        @if(session('status'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs leading-relaxed">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="portal" value="customer">

            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">Mobile Phone or Email (মোবাইল নম্বর অথবা ইমেইল) *</label>
                <input type="text" name="identifier" value="{{ $prefilledId }}" required autofocus placeholder="017xxxxxxxx or you@example.com" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
            </div>

            <button type="submit" class="w-full py-3 px-6 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/30 transition cursor-pointer">
                Send Password Reset Link (রিসেট লিংক পাঠান)
            </button>
        </form>

        <!-- Zero-Cost WhatsApp Support Option for Phone-Only Users -->
        @if(!empty($waDigits))
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200/80 space-y-2 text-xs">
                <p class="font-bold text-emerald-950">Registered with phone number only? (ইমেইল যুক্ত করা না থাকলে?)</p>
                <p class="text-[11px] text-emerald-800 leading-relaxed">
                    Message our support team on WhatsApp to receive a free one-time reset link directly (হোয়াটসঅ্যাপে যোগাযোগ করে ফ্রি রিসেট লিংক নিন)।
                </p>
                <a href="https://wa.me/{{ $waDigits }}?text={{ $waMessage }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shadow-xs">
                    <span>Request Reset Link on WhatsApp (হোয়াটসঅ্যাপ সাপোর্ট)</span>
                </a>
            </div>
        @endif

        <div class="text-center text-xs text-slate-500 pt-3 border-t border-slate-100">
            Remember your password? (পাসওয়ার্ড মনে আছে?)
            <a href="{{ route('login') }}" class="font-bold text-blue-700 hover:underline ml-1">
                Sign In (লগইন করুন)
            </a>
        </div>

    </div>
</div>
@endsection
