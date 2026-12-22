@extends('layouts.auth')
@section('title', 'Create Account — DigiGrow')

@section('content')
<h2 style="margin:0 0 6px; font-size:20px;">Create DigiGrow Account</h2>
<p style="margin:0 0 18px; color:var(--dg-muted); font-size:13px;">Join DigiGrow's NFT ecosystem under an active Sponsor ID.</p>

<form method="POST" action="{{ route('register.post') }}">
    @csrf
    <div class="dg-form-group">
        <label class="dg-label" for="sponsor_id">Sponsor DigiGrow ID</label>
        <input id="sponsor_id" name="sponsor_id" type="text" class="dg-input" data-member-lookup="sponsor-name-preview" value="{{ old('sponsor_id', $prefillSponsorId) }}" placeholder="Enter your sponsor's DigiGrow ID" autocomplete="off" required>
        <div id="sponsor-name-preview" style="font-size:12px; color:var(--dg-success); min-height:16px;">
            {{ $prefillSponsorName ? $prefillSponsorName : '' }}
        </div>
    </div>

    <div class="dg-form-group">
        <label class="dg-label" for="user_name">Full Name</label>
        <input id="user_name" name="user_name" type="text" class="dg-input" value="{{ old('user_name') }}" placeholder="" required>
    </div>

    <div class="dg-form-group">
        <label class="dg-label" for="email">Email Address</label>
        <input id="email" name="email" type="email" class="dg-input" value="{{ old('email') }}" placeholder="" required>
    </div>

    <div class="dg-form-group">
        <label class="dg-label" for="contact">Mobile Number</label>
        <input id="contact" name="contact" type="text" class="dg-input" value="{{ old('contact') }}" placeholder="" required>
    </div>

    <div class="dg-form-group">
        <label class="dg-label" for="password">Password</label>
        <input id="password" name="password" type="password" class="dg-input" minlength="6" required>
    </div>

    <div class="dg-form-group">
        <label class="dg-label" for="password_confirmation">Confirm Password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="dg-input" minlength="6" required>
    </div>

    <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;">Register Account</button>
</form>

<div style="margin-top:16px; text-align:center; font-size:13px; color:var(--dg-muted);">
    Already registered? <a href="{{ route('login') }}">Sign in</a>
</div>
@endsection
