@extends('layouts.app')
@section('title', 'Admin Overview')
@section('breadcrumb', 'Admin Overview')

@section('content')
<div class="dg-hero-card">
    <div style="display:flex;align-items:center;gap:14px;position:relative;z-index:1;">
        <img src="{{ $user->profile_image_url }}" alt="{{ $user->user_name }}" style="width:56px;height:56px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,0.85);box-shadow:0 6px 18px rgba(0,0,0,0.16);background:#fff;flex-shrink:0;">
        <div>
            <div class="dg-hero-eyebrow">Administrator Control</div>
            <h1 class="dg-hero-title">{{ $user->user_name }} ({{ $user->user_id }})</h1>
            <div class="dg-hero-sub">
                Admin Referral ID: <strong class="dg-mono">{{ $adminReferralId }}</strong> · Total NFTs Sold: <strong>{{ $totalNftsSold }}</strong>
            </div>
        </div>
    </div>
    <div class="dg-hero-actions" style="display:flex;gap:8px;flex-wrap:wrap;position:relative;z-index:1;">
        <a href="{{ route('admin.release-nft') }}" class="dg-btn dg-hero-btn-white">Release NFT Slots</a>
        <a href="{{ route('admin.manage-nft') }}" class="dg-btn dg-hero-btn-glass">Manage Settings</a>
    </div>
</div>

@include('partials.timer-card', ['timerSettingsUrl' => route('admin.manage-nft')])

<div class="dg-quick-actions" aria-label="Admin Quick Actions">
    <a href="{{ route('admin.users') }}" class="dg-quick-action">
        <span class="dg-quick-action-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </span>
        <span>Users</span>
    </a>
    <a href="{{ route('admin.deposits') }}" class="dg-quick-action">
        <span class="dg-quick-action-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m8 11 4 4 4-4"/><path d="M8 21h8"/></svg>
        </span>
        <span>Deposits</span>
    </a>
    <a href="{{ route('admin.withdrawals') }}" class="dg-quick-action">
        <span class="dg-quick-action-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V7"/><path d="m8 11 4-4 4 4"/><path d="M5 21h14"/></svg>
        </span>
        <span>Withdraws</span>
    </a>
    <a href="{{ route('admin.kyc') }}" class="dg-quick-action">
        <span class="dg-quick-action-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
        </span>
        <span>KYC Queue</span>
    </a>
</div>

<div class="dg-grid dg-grid-4">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Members (Active / Total)</div>
        <div class="dg-stat-value">{{ $activeUsers }} / {{ $totalUsers }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Total Wallet Liability</div>
        <div class="dg-stat-value accent">₹{{ number_format($totalWalletLiability, 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Current Open Slot</div>
        <div class="dg-stat-value dg-mono">{{ $openSlot?->slot_code ?? 'None' }}</div>
        <div class="dg-stat-sub">{{ $openSlot ? ($openSlot->available_nfts . ' / ' . $openSlot->total_nfts . ' available') : 'Release a new slot' }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Pending Admin Queues</div>
        <div class="dg-stat-value" style="font-size:15px;margin-top:10px;line-height:1.5;">
            <a href="{{ route('admin.deposits') }}">{{ $pendingDepositsCount }} Deposits</a> ·
            <a href="{{ route('admin.withdrawals') }}">{{ $pendingWithdrawalsCount }} Withdrawals</a> ·
            <a href="{{ route('admin.kyc') }}">{{ $pendingKycCount }} KYC</a> ·
            <a href="{{ route('admin.support') }}">{{ $openTicketsCount }} Tickets</a>
        </div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Newest Members</h2>
        <a href="{{ route('admin.users') }}" class="dg-btn dg-btn-secondary dg-btn-sm">Manage All Users</a>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>User Name</th>
                    <th>User ID</th>
                    <th>Sponsor Name</th>
                    <th>Sponsor ID</th>
                    <th>E-Wallet</th>
                    <th>Reg. Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentUsers as $u)
                    <tr>
                        <td><strong>{{ $u->user_name }}</strong></td>
                        <td class="dg-mono">{{ $u->user_id }}</td>
                        <td>{{ $u->sponsor_name ?? '—' }}</td>
                        <td class="dg-mono">{{ $u->sponsor_id ?? '—' }}</td>
                        <td>₹{{ number_format((float)$u->ewallet_balance, 2) }}</td>
                        <td>{{ $u->registration_date?->format('d M Y') ?? '—' }}</td>
                        <td><span class="dg-badge {{ $u->status === 'Active' ? 'dg-badge-success' : 'dg-badge-warning' }}">{{ $u->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
