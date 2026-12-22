@extends('emails.layout')
@section('body')
<h1 style="margin:0 0 16px;font-size:20px;color:#1c1917;">Your password has been reset</h1>
<p style="margin:0 0 16px;">Hello {{ $user->user_name }},</p>
<p style="margin:0 0 16px;">A new password has been created for your {{ $company }} account. Use these details to sign in:</p>
<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;background:#fef7e6;border:1px solid #e4cfa0;border-radius:10px;margin:0 0 20px;">
    <tr><td style="padding:14px 18px;font-size:14px;color:#78716c;width:120px;">User ID</td>
        <td style="padding:14px 18px;font-size:16px;font-weight:700;color:#1c1917;font-family:Menlo,Consolas,monospace;">{{ $user->user_id }}</td></tr>
    <tr><td style="padding:0 18px 14px;font-size:14px;color:#78716c;">New password</td>
        <td style="padding:0 18px 14px;font-size:16px;font-weight:700;color:#1c1917;font-family:Menlo,Consolas,monospace;">{{ $password }}</td></tr>
</table>
<p style="margin:0 0 24px;">
    <a href="{{ $loginUrl }}" style="display:inline-block;background:#d97706;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:8px;">Sign in now</a>
</p>
<p style="margin:0;font-size:13px;color:#78716c;">For your security, please change this password after signing in (Profile → Change Password). Your old password no longer works.</p>
@endsection
