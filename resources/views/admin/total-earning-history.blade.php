@extends('layouts.app')
@section('title', 'Admin Total Earning History')
@section('breadcrumb', 'Total Earning History')

@section('content')
<div class="dg-grid dg-grid-3">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Self Bonus Distributed (10%)</div>
        <div class="dg-stat-value accent">₹{{ number_format($totalSelfBonus, 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Level Income Settled</div>
        <div class="dg-stat-value" style="color:var(--dg-success);">₹{{ number_format($totalLevelPaid, 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Rewards Settled</div>
        <div class="dg-stat-value">₹{{ number_format($totalRewardsPaid, 2) }}</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Platform Maturity Payout Settlements</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Member</th>
                    <th>Origin Slot</th>
                    <th>Maturity Slot</th>
                    <th>NFTs</th>
                    <th>Principal</th>
                    <th>Self Bonus</th>
                    <th>Level + Reward</th>
                    <th>Total Credited</th>
                    <th>Paid At</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payouts as $p)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($payouts, $loop->index) }}</td>
                        <td><strong>{{ $p->user_name }}</strong> <span class="dg-mono" style="color:var(--dg-muted);">({{ $p->user_id }})</span></td>
                        <td class="dg-mono">{{ str_pad((string)$p->origin_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td class="dg-mono">{{ str_pad((string)$p->maturity_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $p->nft_count }}</td>
                        <td>₹{{ number_format((float)$p->principal_amount, 2) }}</td>
                        <td>₹{{ number_format((float)$p->self_bonus_amount, 2) }}</td>
                        <td>₹{{ number_format((float)$p->level_income_released + (float)$p->rewards_released, 2) }}</td>
                        <td><strong style="color:var(--dg-success);">₹{{ number_format((float)$p->total_credited, 2) }}</strong></td>
                        <td>{{ $p->paid_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;color:var(--dg-muted);padding:20px;">No maturity payouts settled yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payouts->links() }}
</div>
@endsection
