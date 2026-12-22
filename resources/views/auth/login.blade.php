@extends('layouts.auth')
@section('title', 'Sign In — DigiGrow')

@section('content')
<h2 style="margin:0 0 6px; font-size:20px;">Sign in to DigiGrow</h2>
<p style="margin:0 0 18px; color:var(--dg-muted); font-size:13px;">Enter your DigiGrow User ID or registered email.</p>

<form method="POST" action="{{ route('login.post') }}">
    @csrf
    <div class="dg-form-group">
        <label class="dg-label" for="login">DigiGrow User ID or Email</label>
        <input id="login" name="login" type="text" class="dg-input" value="{{ old('login') }}" placeholder="Your User ID or email" required autofocus>
    </div>

    <div class="dg-form-group">
        <label class="dg-label" for="password">Password</label>
        <input id="password" name="password" type="password" class="dg-input" placeholder="Enter your password" required>
    </div>

    <div style="display:flex; justify-content:flex-end; align-items:center; margin-bottom:16px; font-size:13px;">
        <a href="{{ route('password.request') }}">Forgot password?</a>
    </div>

    <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;">Sign In</button>
</form>

<div style="margin-top:16px; text-align:center; font-size:13px; color:var(--dg-muted);">
    New to DigiGrow? <a href="{{ route('register') }}">Create your account</a>
</div>

@endsection
