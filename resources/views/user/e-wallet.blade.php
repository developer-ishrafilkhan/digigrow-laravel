@extends('layouts.app')
@section('title', 'E-Wallet (P2P)')
@section('breadcrumb', 'E-Wallet')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-stat-card" style="display:flex;flex-direction:column;justify-content:center;">
        <div class="dg-stat-label">Available E-Wallet Balance</div>
        <div class="dg-stat-value accent" style="font-size:34px;">₹{{ number_format((float)$user->ewallet_balance, 2) }}</div>
        <div class="dg-stat-sub" style="margin-top:8px;">
            DigiGrow Wallet ID: <strong class="dg-mono" style="color:var(--dg-text);">{{ $user->user_id }}</strong>
        </div>
        <p style="color:var(--dg-muted);font-size:12.5px;margin-top:10px;">
            Send funds instantaneously to any active DigiGrow member. Transfers update both E-Wallet balances atomically.
        </p>
    </div>

    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">Send to a Member (P2P Transfer)</h2>
                <p class="dg-card-subtitle">Verify recipient Name automatically before confirming</p>
            </div>
        </div>

        <form id="p2p-transfer-form" method="POST" action="{{ route('user.ewallet.transfer') }}">
            @csrf
            <div class="dg-form-group">
                <label class="dg-label" for="recipient_user_id">Recipient DigiGrow User ID</label>
                <input id="recipient_user_id" name="recipient_user_id" type="text" class="dg-input dg-mono" data-member-lookup="recipient-name-preview" value="{{ old('recipient_user_id') }}" placeholder="DGW..." required>
                <div id="recipient-name-preview" style="font-size:12.5px;font-weight:600;min-height:18px;"></div>
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="p2p-amount">Amount (INR ₹)</label>
                <input id="p2p-amount" name="amount" type="number" step="0.01" min="1" class="dg-input" value="{{ old('amount') }}" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="p2p-note">Note / Narration (Optional)</label>
                <input id="p2p-note" name="note" type="text" class="dg-input" value="{{ old('note') }}" placeholder="Optional reference note">
            </div>
            <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;" onclick="return confirm('Confirm atomic P2P wallet transfer to this member?')">Send Transfer</button>
        </form>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Wallet History</h2>
            <p class="dg-card-subtitle">Complete E-Wallet Credit &amp; Debit ledger</p>
        </div>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Transaction</th>
                    <th>Sent To / Received From</th>
                    <th>Narration</th>
                    <th>Amount</th>
                    <th>Balance After</th>
                    <th>Transaction Details</th>
                    <th>Date &amp; Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($transactions, $loop->index) }}</td>
                        <td>{{ $tx->type }}</td>
                        <td>
                            @if($tx->counterparty_user_id)
                                <div style="font-size:11px;color:var(--dg-muted);font-weight:700;text-transform:uppercase;">{{ $tx->direction === 'Debit' ? 'Sent to' : 'Received from' }}</div>
                                <div style="font-weight:700;">{{ $tx->counterparty_name ?? '—' }}</div>
                                <div class="dg-mono" style="font-size:12px;color:var(--dg-muted);">{{ $tx->counterparty_user_id }}</div>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="dg-badge {{ $tx->direction === 'Credit' ? 'dg-badge-success' : 'dg-badge-danger' }}">{{ $tx->direction }}</span>
                        </td>
                        <td style="font-weight:700;color:{{ $tx->direction === 'Credit' ? 'var(--dg-success)' : 'var(--dg-danger)' }};">
                            {{ $tx->direction === 'Credit' ? '+' : '-' }}₹{{ number_format((float)$tx->amount, 2) }}
                        </td>
                        <td>{{ $tx->balance_after !== null ? '₹'.number_format((float)$tx->balance_after, 2) : '—' }}</td>
                        <td>{{ $tx->audit_note ?? '—' }}</td>
                        <td>{{ $tx->occurred_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        <td><span class="dg-badge dg-badge-info">{{ $tx->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;color:var(--dg-muted);padding:20px;">No wallet transactions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links() }}
</div>
@endsection
