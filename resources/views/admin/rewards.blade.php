@extends('layouts.app')
@section('title', 'Admin Rewards')
@section('breadcrumb', 'Rewards')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Rewards Held Until Maturity</div>
        <div class="dg-stat-value" style="color:var(--dg-warning);">₹{{ number_format($totalHeld, 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Rewards Released</div>
        <div class="dg-stat-value" style="color:var(--dg-success);">₹{{ number_format($totalPaid, 2) }}</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Configured Reward Milestones (5 Active Directs Required)</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>Tier</th>
                    <th>Direct Business Target</th>
                    <th>Reward Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($milestones as $m)
                    <tr>
                        <td>Milestone {{ $m->sort_order }} ({{ $m->label }})</td>
                        <td>₹{{ number_format((float)$m->target_business, 2) }}</td>
                        <td><strong>₹{{ number_format((float)$m->reward_amount, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Member Reward Claims</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>Member ID</th>
                    <th>Milestone</th>
                    <th>Direct Volume</th>
                    <th>Reward</th>
                    <th>Earned At</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($claims as $c)
                    <tr>
                        <td class="dg-mono">{{ $c->user_id }}</td>
                        <td>{{ $c->milestone->label }}</td>
                        <td>₹{{ number_format((float)$c->direct_business_at_claim, 2) }}</td>
                        <td><strong>₹{{ number_format((float)$c->reward_amount, 2) }}</strong></td>
                        <td>{{ $c->earned_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        <td><span class="dg-badge {{ $c->status === 'Paid' ? 'dg-badge-success' : 'dg-badge-warning' }}">{{ $c->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--dg-muted);padding:20px;">No milestone claims earned yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $claims->links() }}
</div>
@endsection
