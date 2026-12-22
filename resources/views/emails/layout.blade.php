<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $company }}</title>
</head>
<body style="margin:0;padding:0;background:#faf9f6;font-family:Inter,'Segoe UI',Arial,sans-serif;color:#1c1917;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf9f6;padding:24px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #efe6d2;border-radius:14px;overflow:hidden;">
            <tr><td style="background:linear-gradient(135deg,#b45309 0%,#d97706 45%,#f59e0b 100%);background-color:#d97706;padding:20px 28px;">
                <span style="font-size:20px;font-weight:800;color:#ffffff;letter-spacing:.2px;">{{ $company }}</span>
            </td></tr>
            <tr><td style="padding:28px;font-size:15px;line-height:1.6;color:#44403c;">
                @yield('body')
            </td></tr>
            <tr><td style="padding:16px 28px;border-top:1px solid #efe6d2;font-size:12px;color:#78716c;">
                You are receiving this email because you have an account with {{ $company }}.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
