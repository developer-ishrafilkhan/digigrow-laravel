@extends('layouts.app')
@section('title', 'Rewards')
@section('breadcrumb', 'Rewards')

@section('content')
<div class="dg-grid dg-grid-4">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Active Directs</div>
        <div class="dg-stat-value accent">{{ $metrics['active_directs'] }} / 5</div>
        <div class="dg-stat-sub">5 active L1 directs unlock rewards</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Direct Business Volume</div>
        <div class="dg-stat-value">₹{{ number_format($metrics['direct_business_volume'], 2) }}</div>
        <div class="dg-stat-sub">Successful L1 NFT purchases only</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Rewards Earned</div>
        <div class="dg-stat-value" style="color:var(--dg-success);">₹{{ number_format($metrics['rewards_earned'], 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Held Until Maturity</div>
        <div class="dg-stat-value" style="color:var(--dg-warning);">₹{{ number_format($metrics['rewards_held'], 2) }}</div>
        <div class="dg-stat-sub">Released with next NFT maturity</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Team Level Reward Milestones</h2>
            <p class="dg-card-subtitle">Each milestone is earned once when you have at least 5 active L1 directs and cross its direct business target.</p>
        </div>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>Milestone</th>
                    <th>Team Business Target</th>
                    <th>Reward Amount</th>
                    <th>Qualification Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($milestones as $m)
                    @php
                        $claim = $metrics['claims_by_milestone_id']->get($m->id);
                        $neededDirects = max(0, $m->required_active_directs - $metrics['active_directs']);
                    @endphp
                    <tr>
                        <td><strong>Milestone {{ $m->sort_order }} ({{ $m->label }})</strong></td>
                        <td>₹{{ number_format((float)$m->target_business, 2) }}</td>
                        <td style="font-weight:700;color:var(--dg-accent);">₹{{ number_format((float)$m->reward_amount, 2) }}</td>
                        <td>
                            @if($claim)
                                <span class="dg-badge {{ $claim->status === 'Paid' ? 'dg-badge-success' : 'dg-badge-info' }}">
                                    {{ $claim->status === 'Paid' ? 'Credited to E-Wallet' : 'Earned · Held until maturity' }}
                                </span>
                            @elseif($neededDirects > 0)
                                <span class="dg-badge dg-badge-muted">Locked · Need {{ $neededDirects }} more active direct(s)</span>
                            @else
                                <span class="dg-badge dg-badge-warning">In Progress · ₹{{ number_format(max(0, (float)$m->target_business - $metrics['direct_business_volume']), 0) }} volume remaining</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
