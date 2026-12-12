@extends('layouts.app')
@section('title', 'Create an Account — CampusStore')
@section('meta_robots', 'noindex, nofollow')

@push('styles')
<style>
.cs-signup {max-width:420px;margin:32px auto;padding:0 16px}
.cs-signup-card {background:white;border:1px solid #e2e8f0;border-radius:20px;padding:28px}
.cs-signup h1 {font-size:24px;font-weight:800;margin:0 0 8px}
.cs-signup p {color:#64748b;font-size:13px;margin-bottom:22px}
.cs-signup label {display:block;font-size:13px;font-weight:600;margin-bottom:8px}
.cs-phone {display:flex;border:1px solid #cbd5e1;border-radius:10px;overflow:hidden;margin-bottom:18px}
.cs-phone span {background:#f1f5f9;padding:12px;font-size:14px}
.cs-phone input {width:100%;min-width:0;padding:12px;font-size:16px;outline:none}
.cs-phone:focus-within {outline:2px solid #2563eb}
.cs-signup .cs-create {display:block;width:100%;padding:12px;border-radius:10px;background:#155dfb;color:white;font-weight:700;cursor:pointer}
.cs-signup .cs-divider {display:flex;align-items:center;gap:12px;margin:20px 0;color:#94a3b8;font-size:12px}
.cs-divider:before,.cs-divider:after {content:"";height:1px;flex:1;background:#e2e8f0}
.cs-signup .cs-google {display:flex;justify-content:center;align-items:center;gap:12px;border:1px solid #cbd5e1;border-radius:10px;padding:12px;font-weight:600}
.cs-google span {font-size:20px;color:#4285f4;font-family:Arial,sans-serif;font-weight:bold}
.cs-signup label.cs-terms {display:flex;align-items:flex-start;gap:8px;margin:16px 0;font-size:11px;font-weight:400;color:#64748b}
.cs-terms input {margin-top:3px}
.cs-signup a.cs-text-link {color:#155dfb}
</style>
@endpush

@section('content')
<div class="cs-signup">
    <div class="cs-signup-card">
        <h1>Create an Account</h1>
        <p>সহজে অর্ডার করতে আপনার মোবাইল নম্বর দিন।</p>
        <form method="POST" action="{{ route('signup.start') }}">
            @csrf
            <label for="signup-phone">Mobile Phone Number (মোবাইল নম্বর)</label>
            <div class="cs-phone">
                <span>+880</span>
                <input id="signup-phone" type="tel" inputmode="numeric"
                    autocomplete="tel-national" name="phone"
                    value="{{ is_string($p = old('phone')) ? $p : '' }}"
                    placeholder="17xxxxxxxx" required maxlength="14">
            </div>
            <label class="cs-terms">
                <input type="checkbox" name="terms" value="1" required>
                <span>I agree to the <a class="cs-text-link" href="{{ route('pages.terms') }}">Terms and Conditions</a>.</span>
            </label>
            <button class="cs-create" type="submit">Create</button>
        </form>
       <div class="cs-divider">অথবা</div>
<a class="cs-google" href="{{ route('google.redirect') }}">
    <span aria-hidden="true">G</span> Continue with Google
</a>
        <p style="margin:20px 0 0;text-align:center">
            আগে অ্যাকাউন্ট আছে?
            <a class="cs-text-link" href="{{ route('login') }}">Sign In</a>
        </p>
    </div>
</div>
@endsection

