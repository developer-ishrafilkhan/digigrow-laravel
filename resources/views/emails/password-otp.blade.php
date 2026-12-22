@extends('emails.layout')
@section('body')
<h1 style="margin:0 0 16px;font-size:20px;color:#1c1917;">Reset your password</h1>
<p style="margin:0 0 16px;">Hello {{ $user->user_name }},</p>
<p style="margin:0 0 16px;">Use this code to reset the password for your {{ $company }} account (User ID <strong style="font-family:Menlo,Consolas,monospace;">{{ $user->user_id }}</strong>):</p>
<div style="margin:0 0 20px;padding:18px;background:#fef7e6;border:1px solid #e4cfa0;border-radius:10px;text-align:center;">
    <span style="font-size:32px;font-weight:800;letter-spacing:10px;color:#1c1917;font-family:Menlo,Consolas,monospace;">{{ $otp }}</span>
</div>
<p style="margin:0 0 12px;">The code expires in {{ $minutes }} minutes and can be used once.</p>
<p style="margin:0;font-size:13px;color:#78716c;">Never share this code with anyone, including people claiming to be from {{ $company }}. If you did not ask to reset your password, ignore this email; your password stays the same.</p>
@endsection
