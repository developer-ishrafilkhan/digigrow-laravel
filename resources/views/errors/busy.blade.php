{{-- Shown only if no database connection could be had for 20 seconds. Must not use the database. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Please wait · DigiGrow</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #faf8f3; color: #1c1917; font-family: system-ui, sans-serif; }
        main { max-width: 360px; margin: 16px; padding: 24px; text-align: center; background: #fff; border: 1px solid #eadfc4; border-radius: 16px; }
        h1 { font-size: 20px; margin: 0 0 8px; } p { font-size: 15px; line-height: 1.5; margin: 0 0 16px; color: #57534e; }
        a { display: inline-block; padding: 12px 20px; border-radius: 12px; background: #b45309; color: #fff; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <h1>Many members are online right now</h1>
    @if($retry)
        <p>This page will open by itself in a few seconds.</p>
        <a href="">Open now</a>
        <script>setTimeout(function () { location.reload(); }, 3000 + Math.random() * 5000);</script>
    @else
        <p>Your request could not be completed. Please check your dashboard first, then try again if needed.</p>
        <a href="{{ route('user.dashboard') }}">Go to dashboard</a>
    @endif
</main>
</body>
</html>
