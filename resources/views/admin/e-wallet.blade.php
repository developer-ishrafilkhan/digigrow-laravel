@extends('layouts.app')
@section('title', 'Admin E-Wallet & Ledger')
@section('breadcrumb', 'E-Wallet & Ledger')

@section('content')
<div class="dg-card-header" style="margin-bottom:10px;">
    <div>
        <h2 class="dg-card-title">Admin Income &amp; Balance</h2>
        <p class="dg-card-subtitle">Admin account <span class="dg-mono">{{ $adminIncome['user_id'] }}</span></p>
    </div>
    <a href="{{ route('admin.ewallet', ['q' => $adminIncome['user_id']]) }}" class="dg-btn dg-btn-secondary dg-btn-sm">View admin ledger</a>
</div>
<div class="dg-grid dg-grid-4">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Admin Available Balance</div>
        <div class="dg-stat-value accent">₹{{ number_format($adminIncome['available'], 2) }}</div>
        <div class="dg-stat-sub">Current admin E-Wallet balance</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Admin Level Income</div>
        <div class="dg-stat-value">₹{{ number_format($adminIncome['level_paid'] + $adminIncome['level_pending'], 2) }}</div>
        <div class="dg-stat-sub">Released ₹{{ number_format($adminIncome['level_paid'], 2) }} · Pending ₹{{ number_format($adminIncome['level_pending'], 2) }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Withdrawal Fee Income</div>
        <div class="dg-stat-value">₹{{ number_format($adminIncome['withdrawal_fees'], 2) }}</div>
        <div class="dg-stat-sub">Service charge on {{ $adminIncome['withdrawal_fee_count'] }} approved withdrawal(s)</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Total Admin Income</div>
        <div class="dg-stat-value" style="color:var(--dg-success);">₹{{ number_format($adminIncome['total'], 2) }}</div>
        <div class="dg-stat-sub">Level income + withdrawal fees</div>
    </div>
</div>

<div class="dg-grid dg-grid-2">
    <div class="dg-stat-card" style="display:flex;flex-direction:column;justify-content:center;">
        <div class="dg-stat-label">Platform Member E-Wallet Liability</div>
        <div class="dg-stat-value accent" style="font-size:34px;">₹{{ number_format($totalLiability, 2) }}</div>
        <div class="dg-stat-sub">Sum of all E-Wallet balances across DigiGrow users</div>
    </div>

    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">Admin E-Wallet Credit / Debit Adjustment</h2>
                <p class="dg-card-subtitle">Atomic update with mandatory audit trail note</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.ewallet.adjust') }}">
            @csrf
            <div class="dg-form-group">
                <label class="dg-label">Target Member DigiGrow ID</label>
                <input name="target_user_id" type="text" class="dg-input dg-mono" data-member-lookup="adj-member-name" placeholder="DGW..." required>
                <div id="adj-member-name" style="font-size:12px;font-weight:600;min-height:16px;"></div>
            </div>
            <div class="dg-grid dg-grid-2">
                <div class="dg-form-group">
                    <label class="dg-label">Direction</label>
                    <select name="direction" class="dg-select" required>
                        <option value="Credit">Wallet Credit (+)</option>
                        <option value="Debit">Wallet Debit (−)</option>
                    </select>
                </div>
                <div class="dg-form-group">
                    <label class="dg-label">Amount (INR ₹)</label>
                    <input name="amount" type="number" step="0.01" min="1" class="dg-input" required>
                </div>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Audit Note</label>
                <input name="audit_note" type="text" class="dg-input" placeholder="Reason for manual adjustment" required>
            </div>
            <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;">Apply Wallet Adjustment</button>
        </form>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Global E-Wallet Ledger</h2>
        <form method="GET" style="display:flex;gap:8px;">
            <input name="q" type="text" class="dg-input" value="{{ $search }}" placeholder="Search ID, name, note" style="width:220px;">
            <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Search</button>
        </form>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>User ID</th>
                    <th>User Name</th>
                    <th>Type</th>
                    <th>Sent To / Received From</th>
                    <th>Amount</th>
                    <th>Audit Note</th>
                    <th>Date (IST)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactions as $tx)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($transactions, $loop->index) }}</td>
                        <td class="dg-mono">{{ $tx->user_id }}</td>
                        <td>{{ $tx->user_name }}</td>
                        <td><span class="dg-badge {{ $tx->direction === 'Credit' ? 'dg-badge-success' : 'dg-badge-danger' }}">{{ $tx->type }}</span></td>
                        <td>
                            @if($tx->counterparty_user_id)
                                <div style="font-size:11px;color:var(--dg-muted);font-weight:700;text-transform:uppercase;">{{ $tx->direction === 'Debit' ? 'Sent to' : 'Received from' }}</div>
                                <div style="font-weight:700;">{{ $tx->counterparty_name ?? '—' }}</div>
                                <div class="dg-mono" style="font-size:12px;color:var(--dg-muted);">{{ $tx->counterparty_user_id }}</div>
                            @else
                                —
                            @endif
                        </td>
                        <td style="font-weight:700;color:{{ $tx->direction === 'Credit' ? 'var(--dg-success)' : 'var(--dg-danger)' }};">
                            {{ $tx->direction === 'Credit' ? '+' : '-' }}₹{{ number_format((float)$tx->amount, 2) }}
                        </td>
                        <td>{{ $tx->audit_note ?? '—' }}</td>
                        <td>{{ $tx->occurred_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        <td><span class="dg-badge dg-badge-info">{{ $tx->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $transactions->links() }}
</div>
@endsection
