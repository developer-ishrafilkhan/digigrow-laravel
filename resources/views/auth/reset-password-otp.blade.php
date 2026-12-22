@extends('layouts.auth')
@section('title', 'Reset Password — DigiGrow')

@section('content')
<h2 style="margin:0 0 6px; font-size:20px;">Enter OTP &amp; New Password</h2>
<p style="margin:0 0 18px; color:var(--dg-muted); font-size:13px;">
    Enter the 6-digit code sent to <strong>{{ $maskedEmail }}</strong>. Check your spam folder if you don't see it.
</p>

<form method="POST" action="{{ route('password.otp.verify') }}">
    @csrf
    <div class="dg-form-group">
        <label class="dg-label" for="otp">6-digit OTP</label>
        <input id="otp" name="otp" type="text" class="dg-input dg-mono dg-otp-input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
               autocomplete="one-time-code" placeholder="••••••" required autofocus>
    </div>
    <div class="dg-form-group">
        <label class="dg-label" for="password">New Password</label>
        <input id="password" name="password" type="password" class="dg-input" minlength="6" placeholder="At least 6 characters" required autocomplete="new-password">
    </div>
    <div class="dg-form-group">
        <label class="dg-label" for="password_confirmation">Confirm New Password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="dg-input" minlength="6" placeholder="Type it again" required autocomplete="new-password">
    </div>
    <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;">Reset Password</button>
</form>

<form method="POST" action="{{ route('password.email') }}" style="margin-top:14px; text-align:center; font-size:13px; color:var(--dg-muted);">
    @csrf
    <input type="hidden" name="login" value="{{ $email }}">
    Didn't get the code?
    <button type="submit" class="dg-link-btn" id="dg-resend" data-wait="{{ $resendSeconds }}">Resend code</button>
</form>

<div style="margin-top:10px; text-align:center; font-size:13px;">
    <a href="{{ route('password.request') }}">Use a different email</a> · <a href="{{ route('login') }}">Back to Sign In</a>
</div>

<script>
(function () {
    var otp = document.getElementById('otp');
    otp.addEventListener('input', function () { otp.value = otp.value.replace(/\D/g, '').slice(0, 6); });

    var btn = document.getElementById('dg-resend');
    var left = parseInt(btn.dataset.wait, 10) || 0;
    var label = btn.textContent;
    function tick() {
        if (left <= 0) { btn.disabled = false; btn.textContent = label; return; }
        btn.disabled = true;
        btn.textContent = label + ' (' + left + 's)';
        left -= 1;
        setTimeout(tick, 1000);
    }
    tick();
})();
</script>
@endsection
