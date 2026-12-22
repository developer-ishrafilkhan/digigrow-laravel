@extends('layouts.app')
@section('title', 'Admin Level Income Ledger')
@section('breadcrumb', 'Level Income')

@section('content')
<div class="dg-grid dg-grid-3">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Pending Maturity</div>
        <div class="dg-stat-value">₹{{ number_format($totalPending, 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Locked (Rollover)</div>
        <div class="dg-stat-value" style="color:var(--dg-warning);">₹{{ number_format($totalLocked, 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Paid Out to E-Wallets</div>
        <div class="dg-stat-value" style="color:var(--dg-success);">₹{{ number_format($totalPaid, 2) }}</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Global 21-Level Commission Ledger ({{ $records->total() }})</h2>
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input name="q" type="text" class="dg-input" value="{{ $search }}" placeholder="Beneficiary, buyer, slot" style="width:200px;">
            <select name="status" class="dg-select" style="width:auto;">
                <option value="">All Status</option>
                <option value="Pending" @selected($status === 'Pending')>Pending</option>
                <option value="Locked" @selected($status === 'Locked')>Locked</option>
                <option value="Paid" @selected($status === 'Paid')>Paid</option>
            </select>
            @include('admin.partials.date-range')
            <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Filter</button>
            @if($from || $to)
                <a href="{{ request()->fullUrlWithQuery(['from' => null, 'to' => null, 'page' => null]) }}" class="dg-filter-clear">Clear dates</a>
            @endif
        </form>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Slot</th>
                    <th>NFTs</th>
                    <th>Beneficiary</th>
                    <th>Buyer</th>
                    <th>Level</th>
                    <th>Amount</th>
                    <th>Maturity Slot</th>
                    <th>Date (IST)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $r)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($records, $loop->index) }}</td>
                        <td class="dg-mono">{{ $r->slot_code }}</td>
                        <td>{{ $r->nft_count }}</td>
                        <td>{{ $r->beneficiary_name }}<br><span class="dg-mono" style="font-size:11px;color:var(--dg-muted);">{{ $r->beneficiary_user_id }}</span></td>
                        <td>{{ $r->buyer_name }}<br><span class="dg-mono" style="font-size:11px;color:var(--dg-muted);">{{ $r->buyer_user_id }}</span></td>
                        <td>L{{ $r->level }} ({{ $r->rate_percent }}%)</td>
                        <td><strong>₹{{ number_format((float)$r->amount, 2) }}</strong></td>
                        <td class="dg-mono">{{ $r->bound_maturity_slot ? str_pad((string)$r->bound_maturity_slot, 7, '0', STR_PAD_LEFT) : 'Unbound' }}</td>
                        <td>{{ $r->achievement_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        <td><span class="dg-badge {{ $r->status === 'Paid' ? 'dg-badge-success' : ($r->status === 'Locked' ? 'dg-badge-warning' : 'dg-badge-info') }}">{{ $r->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;color:var(--dg-muted);padding:20px;">No level income records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</div>
@endsection
