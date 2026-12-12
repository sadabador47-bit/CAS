@extends('layouts.app')

@section('title', 'Set New Password (নতুন পাসওয়ার্ড) — ' . \App\Models\Setting::get('site_name', 'CampusStore'))
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="max-w-md sm:max-w-lg mx-auto px-4 py-8 sm:py-14">
    <div class="bg-white p-5 sm:p-8 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-5 sm:space-y-6">

        <div class="text-center space-y-1">
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">Set New Password (নতুন পাসওয়ার্ড দিন)</h1>
            <p class="text-xs text-slate-500">Choose a strong new password of at least 8 characters (কমপক্ষে ৮ অক্ষরের পাসওয়ার্ড দিন)</p>
        </div>

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            @if(!empty($uid))
                <input type="hidden" name="uid" value="{{ $uid }}">
                <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-[11px] font-medium">
                    One-time account recovery link verified (ওয়ান-টাইম পাসওয়ার্ড রিসেট লিংক)।
                </div>
            @else
                <div class="space-y-1.5">
                    <label class="font-bold text-slate-700">Email Address (ইমেইল) *</label>
                    <input type="email" name="email" value="{{ is_string($v = old('email')) ? $v : $email }}" required placeholder="you@example.com" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                <div class="space-y-1.5">
                    <label class="font-bold text-slate-700">New Password (নতুন পাসওয়ার্ড) *</label>
                    <input type="password" name="password" required minlength="8" placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    <span class="text-[10px] text-slate-400 block">Min 8 characters (কমপক্ষে ৮ অক্ষর)</span>
                </div>

                <div class="space-y-1.5">
                    <label class="font-bold text-slate-700">Confirm Password (পুনরায় দিন) *</label>
                    <input type="password" name="password_confirmation" required minlength="8" placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-3 px-6 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/30 transition cursor-pointer">
                    Update Password (পাসওয়ার্ড পরিবর্তন করুন)
                </button>
            </div>
        </form>

    </div>
</div>
@endsection
