@extends('layouts.app')
@section('title', 'Level Income')
@section('breadcrumb', 'Level Income')

@section('content')
<div class="dg-grid dg-grid-4">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Total Level Income</div>
        <div class="dg-stat-value accent">₹{{ number_format((float)$user->level_income_total, 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Pending Maturity</div>
        <div class="dg-stat-value">₹{{ number_format($pendingTotal, 2) }}</div>
        <div class="dg-stat-sub">Bound to active NFT slot</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Locked (Rollover)</div>
        <div class="dg-stat-value" style="color:var(--dg-warning);">₹{{ number_format($lockedTotal, 2) }}</div>
        <div class="dg-stat-sub">Releases with next NFT purchase & maturity</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Active Directs</div>
        <div class="dg-stat-value" style="color:var(--dg-success);">{{ $activeDirects }}</div>
        <div class="dg-stat-sub">{{ $requireDirects ? 'Direct gating enabled' : 'All 21 levels open' }}</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Level Unlock</h2>
    </div>
    <div class="dg-grid dg-grid-4" style="font-size:13px;">
        @foreach([['L1', '2%', 1], ['L2 – L3', '1% · 0.5%', 2], ['L4 – L7', '0.4% – 0.2%', 3], ['L8 – L21', '0.1%', 4]] as [$levels, $pct, $need])
            @php $open = ! $requireDirects || $activeDirects >= $need; @endphp
            <div style="background:var(--dg-surface-2);padding:12px;border-radius:10px;border:1px solid var(--dg-border);">
                <strong>{{ $levels }}</strong> <span style="color:var(--dg-muted);">· {{ $pct }}</span><br>
                <span style="color:{{ $open ? 'var(--dg-success)' : 'var(--dg-danger)' }};font-weight:600;">
                    {{ $need }} Direct{{ $need > 1 ? 's' : '' }} · {{ $open ? '✓ Open' : 'Locked' }}
                </span>
            </div>
        @endforeach
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Level Income History</h2>
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input type="text" name="q" class="dg-input" value="{{ $search }}" placeholder="Search buyer ID, name, slot" style="width:190px;">
            <input type="date" name="from" class="dg-input" value="{{ $from }}" style="width:auto;">
            <input type="date" name="to" class="dg-input" value="{{ $to }}" style="width:auto;">
            <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Filter</button>
        </form>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Slot No.</th>
                    <th>No. of NFT</th>
                    <th>Buyer User ID</th>
                    <th>Buyer Name</th>
                    <th>Level</th>
                    <th>Amount</th>
                    <th>Bound Maturity Slot</th>
                    <th>Achievement Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($records, $loop->index) }}</td>
                        <td class="dg-mono">{{ $rec->slot_code }}</td>
                        <td>{{ $rec->nft_count }}</td>
                        <td class="dg-mono">{{ $rec->buyer_user_id }}</td>
                        <td>{{ $rec->buyer_name }}</td>
                        <td><span class="dg-badge dg-badge-info">L{{ $rec->level }} ({{ $rec->rate_percent }}%)</span></td>
                        <td><strong>₹{{ number_format((float)$rec->amount, 2) }}</strong></td>
                        <td class="dg-mono">{{ $rec->bound_maturity_slot ? str_pad((string)$rec->bound_maturity_slot, 7, '0', STR_PAD_LEFT) : 'Awaiting Buy' }}</td>
                        <td>{{ $rec->achievement_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                        <td>
                            <span class="dg-badge {{ $rec->status === 'Paid' ? 'dg-badge-success' : ($rec->status === 'Locked' ? 'dg-badge-warning' : 'dg-badge-info') }}">
                                {{ $rec->status }}
                            </span>
                            @php $needDirects = \App\Services\LevelIncomeService::requiredDirectsForLevel((int) $rec->level); @endphp
                            @if($rec->status !== 'Paid' && $requireDirects && ! $user->isAdmin() && $activeDirects < $needDirects)
                                <div style="font-size:11px;color:var(--dg-warning);margin-top:4px;white-space:nowrap;">
                                    Level not open yet · needs {{ $needDirects }} active direct{{ $needDirects > 1 ? 's' : '' }} (you have {{ $activeDirects }})
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;color:var(--dg-muted);padding:20px;">No level income records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</div>
@endsection
