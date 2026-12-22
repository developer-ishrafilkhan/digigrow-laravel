@extends('layouts.app')
@section('title', 'Dashboard Overview')
@section('breadcrumb', 'Overview')

@section('content')
<div class="dg-hero-card">
    <div style="display:flex;align-items:center;gap:14px;position:relative;z-index:1;">
        <img src="{{ $user->profile_image_url }}" alt="{{ $user->user_name }}" style="width:56px;height:56px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,0.85);box-shadow:0 6px 18px rgba(0,0,0,0.16);background:#fff;flex-shrink:0;">
        <div>
            <div class="dg-hero-eyebrow">Welcome Back</div>
            <h1 class="dg-hero-title">{{ $user->user_name }}</h1>
            <div class="dg-hero-sub">
                {{ now('Asia/Kolkata')->format('l, F j, Y') }} ·
                <span class="dg-hero-pill">{{ $user->status }}</span>
            </div>
        </div>
    </div>
    <div class="dg-hero-actions" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;position:relative;z-index:1;">
        <button type="button" class="dg-btn dg-hero-btn-glass dg-btn-sm" data-copy-text="{{ $referralUrl }}">Copy Referral Link</button>
        <button type="button" class="dg-btn dg-hero-btn-glass dg-btn-sm dg-share-btn" data-share-url="{{ $referralUrl }}" data-share-text="Join DigiGrow using my referral link:" title="Share referral link" aria-label="Share referral link">
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/></svg>
        </button>
    </div>
</div>

<div class="dg-wallet-strip">
    <div class="dg-wallet-strip-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7H5a2 2 0 0 1 0-4h13v4"/><path d="M3 5v14a2 2 0 0 0 2 2h15V7"/><circle cx="16" cy="14" r="1.5"/></svg>
    </div>
    <div class="dg-wallet-strip-body">
        <div class="dg-stat-label">E-Wallet Balance</div>
        <div class="dg-wallet-strip-value">₹{{ number_format((float) $user->ewallet_balance, 2) }}</div>
        <div class="dg-stat-sub">Available to buy NFTs · 1 NFT = ₹{{ number_format($nftPrice, 0) }}</div>
    </div>
    <div class="dg-wallet-strip-actions">
        <a href="{{ route('user.deposits') }}" class="dg-btn dg-btn-primary dg-btn-sm">Deposit</a>
        <a href="{{ route('user.ewallet') }}" class="dg-btn dg-btn-secondary dg-btn-sm">Wallet</a>
    </div>
</div>

@include('partials.timer-card')

<div class="dg-card" id="buy-nft">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Buy NFT</h2>
            <p class="dg-card-subtitle">1 NFT = ₹{{ number_format($nftPrice, 0) }} · Auto-Matures +10% Bonus after 3 Slots · Paid from your E-Wallet</p>
        </div>
        <div class="dg-buy-head-actions">
            <span data-slot-badge class="dg-badge {{ $openSlots->isNotEmpty() ? 'dg-badge-success' : 'dg-badge-danger' }}">
                {{ $openSlots->isNotEmpty() ? 'Booking Open' : 'Sold Out' }}
            </span>
            <button type="button" class="dg-btn dg-btn-primary dg-nft-refresh-btn" data-nft-refresh="{{ route('user.nft-availability') }}" title="Check how many NFTs are available right now">↻ Refresh</button>
        </div>
    </div>
    @include('partials.nft-purchase-form')
</div>

<div class="dg-card dg-booking-card">
    <div class="dg-booking-notes">
        <div class="dg-booking-note">Booking Slot Auto Management Pay Rupees.</div>
        <div class="dg-booking-note">Process Start After 1 hour from Booking Time</div>
    </div>
    <div class="dg-card-header" style="margin-top:4px;">
        <h2 class="dg-card-title">My NFT Bookings</h2>
        <a href="{{ route('user.nft-history') }}" class="dg-btn dg-btn-secondary dg-btn-sm">View Full History</a>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>Booking Date</th>
                    <th>Slot No.</th>
                    <th>No. Of NFT</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentBookings as $b)
                    <tr>
                        <td>{{ $b->booked_at->format('d M Y, h:i A') }}</td>
                        <td class="dg-mono">{{ $b->slot_code }}</td>
                        <td>
                            <strong>{{ $b->nfts }} NFT{{ $b->nfts > 1 ? 's' : '' }}</strong>
                            <span style="color:var(--dg-muted);">· #{{ $b->first_nft }}{{ $b->last_nft != $b->first_nft ? '–#'.$b->last_nft : '' }}</span>
                        </td>
                        <td><span class="dg-badge {{ $b->status_label === 'Matured' ? 'dg-badge-success' : 'dg-badge-info' }}">{{ $b->status_label }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;color:var(--dg-muted);padding:20px;">No NFT bookings yet. <a href="#buy-nft">Book your first NFT</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="dg-quick-actions" aria-label="Quick Actions">
    <a href="{{ route('user.deposits') }}" class="dg-quick-action">
        <span class="dg-quick-action-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m8 11 4 4 4-4"/><path d="M8 21h8"/></svg>
        </span>
        <span>Deposit</span>
    </a>
    <a href="#buy-nft" class="dg-quick-action">
        <span class="dg-quick-action-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/></svg>
        </span>
        <span>Buy NFT</span>
    </a>
    <a href="{{ route('user.ewallet') }}" class="dg-quick-action">
        <span class="dg-quick-action-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        </span>
        <span>P2P Send</span>
    </a>
    <a href="{{ route('user.withdrawal') }}" class="dg-quick-action">
        <span class="dg-quick-action-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V7"/><path d="m8 11 4-4 4 4"/><path d="M5 21h14"/></svg>
        </span>
        <span>Withdraw</span>
    </a>
</div>

<div class="dg-grid dg-grid-4">
    <div class="dg-stat-card">
        <div class="dg-stat-label">E-Wallet Balance</div>
        <div class="dg-stat-value accent">₹{{ number_format((float)$user->ewallet_balance, 2) }}</div>
        <div class="dg-stat-sub">Available for NFTs &amp; P2P</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Total Team / Active</div>
        <div class="dg-stat-value">{{ $totalTeam }} / <span style="color:var(--dg-success);">{{ $activeTeam }}</span></div>
        <div class="dg-stat-sub">Across 21 referral levels</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Total Earning</div>
        <div class="dg-stat-value">₹{{ number_format($totalEarning, 2) }}</div>
        <div class="dg-stat-sub">Self ₹{{ number_format($selfBonus, 0) }} · Level ₹{{ number_format($levelIncome, 0) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Rewards</div>
        <div class="dg-stat-value">₹{{ number_format($rewards, 2) }}</div>
        <div class="dg-stat-sub">Direct business milestones</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Personal &amp; Sponsor Details</h2>
            <p class="dg-card-subtitle">Account overview and referral link</p>
        </div>
        <a href="{{ route('user.profile') }}" class="dg-btn dg-btn-secondary dg-btn-sm">Edit Profile</a>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <tbody>
                <tr><td style="color:var(--dg-muted);">DigiGrow ID</td><td class="dg-mono"><strong>{{ $user->user_id }}</strong></td></tr>
                <tr><td style="color:var(--dg-muted);">Sponsor</td><td>{{ $user->sponsor_name ?? '—' }} <span class="dg-mono" style="color:var(--dg-muted);">({{ $user->sponsor_id ?? '—' }})</span></td></tr>
                <tr><td style="color:var(--dg-muted);">Email</td><td>{{ $user->email }}</td></tr>
                <tr><td style="color:var(--dg-muted);">Contact</td><td>{{ $user->contact }}</td></tr>
                <tr><td style="color:var(--dg-muted);">Registration Date</td><td>{{ $user->registration_date?->format('d M Y') ?? '—' }}</td></tr>
                <tr><td style="color:var(--dg-muted);">Activation Date</td><td>{{ $user->activation_date?->format('d M Y') ?? 'Pending NFT Buy' }}</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
