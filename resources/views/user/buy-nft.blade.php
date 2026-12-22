@extends('layouts.app')
@section('title', 'Buy NFT')
@section('breadcrumb', 'NFT · Buy NFT')

@section('content')
@include('partials.timer-card')

<div class="dg-stat-card" style="margin-bottom:18px;">
    <div class="dg-stat-label">Your E-Wallet</div>
    <div class="dg-stat-value">₹{{ number_format((float)$user->ewallet_balance, 2) }}</div>
    <div class="dg-stat-sub">Unit Price: ₹{{ number_format($nftPrice, 0) }} / NFT</div>
</div>

<div class="dg-grid dg-grid-2">
    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">Purchase NFT</h2>
                <p class="dg-card-subtitle">1 NFT = ₹{{ number_format($nftPrice, 0) }} · Auto-Matures +10% Bonus after 3 Slots</p>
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

    <div class="dg-card">
        <div class="dg-card-header">
            <h2 class="dg-card-title">How Maturity &amp; Level Release Work</h2>
        </div>
        <ul style="margin:0;padding-left:18px;color:var(--dg-muted);display:flex;flex-direction:column;gap:8px;font-size:13.5px;">
            <li>Buying in Slot <strong class="dg-mono" style="color:var(--dg-text);">S</strong> returns <strong style="color:var(--dg-success);">110% (Capital + 10% Self Bonus)</strong> automatically when Slot <strong class="dg-mono" style="color:var(--dg-text);">S + 3</strong> completes selling out.</li>
            <li>Same-day IST Level Income attaches to the NFT you buy that calendar day and releases with its maturity slot.</li>
            <li>If you earned Level Income on a day you did <strong>not</strong> buy an NFT, it remains safely held and automatically attaches to your <strong>next NFT purchase's maturity slot</strong>.</li>
            <li>All payouts are credited straight to your E-Wallet atomically.</li>
        </ul>
    </div>
</div>
@endsection
