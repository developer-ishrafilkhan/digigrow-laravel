@extends('layouts.auth')
@section('title', 'Forgot Password — DigiGrow')

@section('content')
<h2 style="margin:0 0 6px; font-size:20px;">Forgot Password</h2>
<p style="margin:0 0 18px; color:var(--dg-muted); font-size:13px;">
    Enter your registered email or DigiGrow User ID. We'll email you a 6-digit code to reset your password.
</p>

<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="dg-form-group">
        <label class="dg-label" for="login">Email or DigiGrow User ID</label>
        <input id="login" name="login" type="text" class="dg-input" value="{{ old('login') }}" placeholder="you@example.com or DGW..." required autofocus autocomplete="username">
    </div>
    <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;">Send OTP</button>
</form>

<div style="margin-top:16px; text-align:center; font-size:13px;">
    <a href="{{ route('login') }}">← Back to Sign In</a>
</div>
@endsection
