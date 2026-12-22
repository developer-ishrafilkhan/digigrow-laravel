<!DOCTYPE html>
<html lang="en" data-theme="bitcoin-gold">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'DigiGrow Digital Ecosystem')</title>
    @include('partials.pwa-head')
    <link rel="stylesheet" href="{{ asset('assets/css/digigrow-app.css') }}?v={{ filemtime(public_path('assets/css/digigrow-app.css')) }}">
</head>
<body>
    <div class="dg-auth-install">@include('partials.pwa-install', ['class' => 'dg-install-btn-float'])</div>
    <div class="dg-auth-wrap">
        <div class="dg-auth-card">
            <div style="text-align:center; margin-bottom:20px;">
                <img src="{{ asset('assets/img/logo.png') }}" alt="DigiGrow" style="height:44px; width:auto;">
            </div>

            @if(session('success'))
                <div class="dg-alert dg-alert-success" style="margin-bottom:14px;">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="dg-alert dg-alert-error" style="margin-bottom:14px;">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="dg-alert dg-alert-error" style="margin-bottom:14px;">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </div>
    </div>
    @include('partials.pwa-ios-modal')
    <script src="{{ asset('assets/js/digigrow-app.js') }}?v={{ filemtime(public_path('assets/js/digigrow-app.js')) }}"></script>
</body>
</html>
