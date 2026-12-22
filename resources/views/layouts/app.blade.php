@php
    $authUser = auth()->user();
    $isAdminArea = request()->routeIs('admin.*');
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="bitcoin-gold">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — DigiGrow</title>
    @include('partials.pwa-head')
    <link rel="stylesheet" href="{{ asset('assets/css/digigrow-app.css') }}?v={{ filemtime(public_path('assets/css/digigrow-app.css')) }}">
</head>
<body data-reload-in="{{ app(\App\Services\BookingWindowService::class)->status()['seconds_remaining'] }}">
<div class="dg-shell">
    <div id="dg-sidebar-backdrop" class="dg-sidebar-backdrop" aria-hidden="true"></div>

    <aside id="dg-sidebar" class="dg-sidebar" aria-label="Dashboard Navigation">
        <div class="dg-sidebar-brand">
            <div class="dg-sidebar-brand-row">
                <a href="{{ $isAdminArea ? route('admin.dashboard') : route('user.dashboard') }}" style="display:flex;align-items:center;gap:10px;text-decoration:none;">
                    <img src="{{ asset('assets/img/logo.png') }}" alt="DigiGrow" class="dg-brand-logo">
                </a>
                <button type="button" id="dg-sidebar-close" class="dg-sidebar-close" aria-label="Close Menu">✕</button>
            </div>

            <div class="dg-member-card">
                <div class="dg-member-avatar-wrap">
                    <img src="{{ $authUser->profile_image_url }}" alt="{{ $authUser->user_name }}" class="dg-member-avatar">
                    <span class="dg-member-status-dot {{ $authUser->status === 'Active' ? '' : 'pending' }}" title="Status: {{ $authUser->status }}"></span>
                </div>
                <div class="dg-member-meta">
                    <div class="dg-member-name">{{ $authUser->user_name }}</div>
                    <div class="dg-member-sub">
                        <span class="dg-member-id">{{ $authUser->user_id }}</span>
                        <span class="dg-member-role-pill">{{ $isAdminArea ? 'Admin' : $authUser->status }}</span>
                    </div>
                </div>
                <a href="{{ route('user.profile') }}" class="dg-member-edit-btn" title="Edit Profile &amp; Photo" aria-label="Edit Profile">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                    </svg>
                </a>
            </div>

            @if($authUser->isAdmin())
                <div class="dg-mode-switch" role="tablist" aria-label="Panel Switcher">
                    <a href="{{ route('admin.dashboard') }}" class="dg-mode-pill {{ $isAdminArea ? 'active' : '' }}">Admin Panel</a>
                    <a href="{{ route('user.dashboard') }}" class="dg-mode-pill {{ !$isAdminArea ? 'active' : '' }}">Member View</a>
                </div>
            @endif
        </div>

        <div class="dg-sidebar-scroll">
            @if($isAdminArea)
                <nav class="dg-nav" aria-label="Admin Navigation">
                    <a class="dg-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>
                        </span>
                        <span class="dg-nav-label">Overview</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <span class="dg-nav-label">User Details</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.ewallet*') ? 'active' : '' }}" href="{{ route('admin.ewallet') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                        </span>
                        <span class="dg-nav-label">E-Wallet &amp; Ledger</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.deposits*') ? 'active' : '' }}" href="{{ route('admin.deposits') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m8 11 4 4 4-4"/><path d="M8 21h8"/></svg>
                        </span>
                        <span class="dg-nav-label">Deposits Queue</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.withdrawals*') ? 'active' : '' }}" href="{{ route('admin.withdrawals') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V7"/><path d="m8 11 4-4 4 4"/><path d="M5 21h14"/></svg>
                        </span>
                        <span class="dg-nav-label">Withdrawals</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.kyc*') ? 'active' : '' }}" href="{{ route('admin.kyc') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <span class="dg-nav-label">KYC Verification</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.release-nft*') ? 'active' : '' }}" href="{{ route('admin.release-nft') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </span>
                        <span class="dg-nav-label">Release NFT Slots</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.manage-nft*') ? 'active' : '' }}" href="{{ route('admin.manage-nft') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1.04 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                        </span>
                        <span class="dg-nav-label">Manage NFT Settings</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.buy-nft*') ? 'active' : '' }}" href="{{ route('admin.buy-nft') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        </span>
                        <span class="dg-nav-label">Buy NFT</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.nft-history') ? 'active' : '' }}" href="{{ route('admin.nft-history') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                        <span class="dg-nav-label">Buy NFT History</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.referrals') ? 'active' : '' }}" href="{{ route('admin.referrals') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                        </span>
                        <span class="dg-nav-label">My Referrals</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.team-level') ? 'active' : '' }}" href="{{ route('admin.team-level') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="2" width="6" height="5" rx="1"/><rect x="2" y="17" width="6" height="5" rx="1"/><rect x="16" y="17" width="6" height="5" rx="1"/><path d="M5 17v-3h14v3"/><path d="M12 7v7"/></svg>
                        </span>
                        <span class="dg-nav-label">Team Level (21)</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.level-income') ? 'active' : '' }}" href="{{ route('admin.level-income') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        </span>
                        <span class="dg-nav-label">Level Income</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.rewards') ? 'active' : '' }}" href="{{ route('admin.rewards') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                        </span>
                        <span class="dg-nav-label">Rewards</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.earning-history') ? 'active' : '' }}" href="{{ route('admin.earning-history') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg>
                        </span>
                        <span class="dg-nav-label">Total Earning History</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.receive') ? 'active' : '' }}" href="{{ route('admin.receive') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="7 13 12 18 17 13"/><polyline points="7 6 12 11 17 6"/></svg>
                        </span>
                        <span class="dg-nav-label">Maturity Receive</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.pay') ? 'active' : '' }}" href="{{ route('admin.pay') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 11 12 6 7 11"/><polyline points="17 18 12 13 7 18"/></svg>
                        </span>
                        <span class="dg-nav-label">Maturity Pay</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.support*') ? 'active' : '' }}" href="{{ route('admin.support') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </span>
                        <span class="dg-nav-label">Help Center</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.bulk-email*') ? 'active' : '' }}" href="{{ route('admin.bulk-email') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        </span>
                        <span class="dg-nav-label">Bulk Email</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}" href="{{ route('admin.settings') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        </span>
                        <span class="dg-nav-label">Settings</span>
                    </a>
                </nav>
            @else
                <nav class="dg-nav" aria-label="Member Navigation">
                    <a class="dg-nav-link {{ request()->routeIs('user.dashboard') ? 'active' : '' }}" href="{{ route('user.dashboard') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        </span>
                        <span class="dg-nav-label">Dashboard</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.deposits*') ? 'active' : '' }}" href="{{ route('user.deposits') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m8 11 4 4 4-4"/><path d="M8 21h8"/></svg>
                        </span>
                        <span class="dg-nav-label">Deposits</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.ewallet*') ? 'active' : '' }}" href="{{ route('user.ewallet') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                        </span>
                        <span class="dg-nav-label">E-Wallet (P2P)</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.referrals') ? 'active' : '' }}" href="{{ route('user.referrals') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <span class="dg-nav-label">My Referrals</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.team-level') ? 'active' : '' }}" href="{{ route('user.team-level') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="2" width="6" height="5" rx="1"/><rect x="2" y="17" width="6" height="5" rx="1"/><rect x="16" y="17" width="6" height="5" rx="1"/><path d="M5 17v-3h14v3"/><path d="M12 7v7"/></svg>
                        </span>
                        <span class="dg-nav-label">Team Level</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.nft-history') ? 'active' : '' }}" href="{{ route('user.nft-history') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                        <span class="dg-nav-label">Buy NFT History</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.level-income') ? 'active' : '' }}" href="{{ route('user.level-income') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        </span>
                        <span class="dg-nav-label">Level Income</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.rewards') ? 'active' : '' }}" href="{{ route('user.rewards') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                        </span>
                        <span class="dg-nav-label">Rewards</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.earning-history') ? 'active' : '' }}" href="{{ route('user.earning-history') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg>
                        </span>
                        <span class="dg-nav-label">Total Earning History</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.withdrawal*') ? 'active' : '' }}" href="{{ route('user.withdrawal') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V7"/><path d="m8 11 4-4 4 4"/><path d="M5 21h14"/></svg>
                        </span>
                        <span class="dg-nav-label">Withdrawal (5% Fee)</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.kyc*') ? 'active' : '' }}" href="{{ route('user.kyc') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <span class="dg-nav-label">KYC Bank Details</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.pay') ? 'active' : '' }}" href="{{ route('user.pay') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                        </span>
                        <span class="dg-nav-label">Pay</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.receive') ? 'active' : '' }}" href="{{ route('user.receive') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="17" y1="7" x2="7" y2="17"/><polyline points="17 17 7 17 7 7"/></svg>
                        </span>
                        <span class="dg-nav-label">Receive</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.profile*') ? 'active' : '' }}" href="{{ route('user.profile') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                        <span class="dg-nav-label">My Profile</span>
                    </a>
                    <a class="dg-nav-link {{ request()->routeIs('user.support*') ? 'active' : '' }}" href="{{ route('user.support') }}">
                        <span class="dg-nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </span>
                        <span class="dg-nav-label">Support / Help Center</span>
                    </a>
                </nav>
            @endif
        </div>

        <div class="dg-sidebar-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dg-logout-btn">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <section class="dg-main">
        <header class="dg-topbar">
            <div class="dg-topbar-left">
                <button type="button" id="dg-mobile-toggle" class="dg-mobile-btn" aria-label="Menu">☰</button>
                <div class="dg-breadcrumb">
                    <span class="dg-topbar-prefix">{{ $isAdminArea ? 'Admin' : 'DigiGrow' }} / </span><strong>@yield('breadcrumb', 'Overview')</strong>
                </div>
            </div>

            <div class="dg-topbar-right">
                @include('partials.pwa-install')
                <a href="{{ route('user.profile') }}" class="dg-topbar-avatar-link" title="{{ $authUser->user_name }}">
                    <img src="{{ $authUser->profile_image_url }}" alt="{{ $authUser->user_name }}">
                    <span class="dg-topbar-avatar-name">{{ $authUser->user_name }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="dg-topbar-logout-form">
                    @csrf
                    <button type="submit" class="dg-topbar-logout" title="Logout" aria-label="Logout">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        <span class="dg-topbar-logout-label">Logout</span>
                    </button>
                </form>
            </div>
        </header>

        <div class="dg-content">
            @if(session('success'))
                <div class="dg-alert dg-alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="dg-alert dg-alert-error">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="dg-alert dg-alert-error">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </div>
    </section>
</div>
@include('partials.pwa-ios-modal')
@if(is_array(session('nft_purchase')))
    @include('partials.nft-purchase-popup', ['receipt' => session('nft_purchase')])
@endif
<script src="{{ asset('assets/js/digigrow-app.js') }}?v={{ filemtime(public_path('assets/js/digigrow-app.js')) }}"></script>
@stack('scripts')
</body>
</html>
