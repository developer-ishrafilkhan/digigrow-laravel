@extends('layouts.app')
@section('title', 'Manage NFT Settings')
@section('breadcrumb', 'Manage NFT')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">Manage NFT &amp; Plan Rules</h2>
                <p class="dg-card-subtitle">Purchase limits, payment accounts, direct-count gating &amp; rollover settings</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.manage-nft.update') }}">
            @csrf
            <div class="dg-grid dg-grid-2">
                <div class="dg-form-group">
                    <label class="dg-label">Min NFTs per Buy</label>
                    <input name="min_nft_per_buy" type="number" min="1" max="5" class="dg-input" value="{{ $minNftPerBuy }}" required>
                </div>
                <div class="dg-form-group">
                    <label class="dg-label">Max NFTs per Purchase (1–10)</label>
                    <select name="max_nft_per_buy" class="dg-select">
                        @for($n = 1; $n <= 10; $n++)
                            <option value="{{ $n }}" @selected($maxNftPerBuy === $n)>{{ $n }} NFT{{ $n > 1 ? 's' : '' }}</option>
                        @endfor
                    </select>
                    <div style="font-size:12px;color:var(--dg-muted);margin-top:4px;">Limit for one purchase. Members can buy again as many times as they like.</div>
                </div>
            </div>

            <div class="dg-grid dg-grid-2">
                <div class="dg-form-group">
                    <label class="dg-label">Unit Price (INR ₹)</label>
                    <input name="nft_price" type="number" step="1" min="100" class="dg-input" value="{{ $nftPrice }}" required>
                </div>
                <div class="dg-form-group">
                    <label class="dg-label">Admin UPI ID</label>
                    <input name="upi_id" type="text" class="dg-input" value="{{ $upiId }}" required>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:10px;margin:14px 0 18px;background:var(--dg-surface-2);padding:14px;border-radius:10px;border:1px solid var(--dg-border);">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="require_directs_for_levels" value="1" @checked($requireDirects)>
                    <span>Require Direct Referrals to Unlock Levels (`1→L1`, `2→L2-3`, `3→L4-7`, `4→L8-21`) — per DigiGrow-1.pdf</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="enable_level_income_rollover" value="1" @checked($enableRollover)>
                    <span>Enable Level Income Rollover (hold Level Income earned without same-day NFT buy until next NFT buy)</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="auto_release_next_slot" value="1" @checked($autoRelease)>
                    <span>Automatically open next NFT slot at 09:00 AM IST daily (when previous slot is sold out; slot amount increases every 3 days)</span>
                </label>
            </div>

            <button type="submit" class="dg-btn dg-btn-primary">Save Settings</button>
        </form>
    </div>

    <div class="dg-card" style="height:fit-content;">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">IST 09:00 AM Timer Sync</h2>
                <p class="dg-card-subtitle">Booking open 24 hours · Next slot opens at 09:00 AM IST after the current slot sells out</p>
            </div>
            <span class="dg-badge {{ $window['is_open'] ? 'dg-badge-success' : 'dg-badge-danger' }}">
                {{ $window['is_open'] ? 'Open' : 'Closed' }}
            </span>
        </div>

        <div style="background:var(--dg-surface-2);padding:14px;border-radius:10px;border:1px solid var(--dg-border);margin-bottom:14px;font-size:13px;">
            <div>Current IST: <strong>{{ $window['now_ist']->format('d M Y, H:i:s') }}</strong></div>
            <div>Last Synced: <strong>{{ $window['last_synced_at'] ?? 'Never' }}</strong></div>
        </div>

        <form method="POST" action="{{ route('admin.manage-nft.sync-timer') }}">
            @csrf
            <button type="submit" class="dg-btn dg-btn-secondary" style="width:100%;">Sync 09:00 IST Timer</button>
        </form>
    </div>
</div>
@endsection
