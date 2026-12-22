@extends('layouts.app')
@section('title', 'Bank Withdrawal')
@section('breadcrumb', 'Wallet Sell · Withdrawal')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">Wallet Sell / Bank Withdrawal</h2>
                <p class="dg-card-subtitle">{{ $chargeRate }}% Wallet Sell Charge applies per request</p>
            </div>
            <span class="dg-badge dg-badge-info">Balance: ₹{{ number_format((float)$user->ewallet_balance, 2) }}</span>
        </div>

        @if(!$kyc || $kyc->status !== 'Success')
            <div class="dg-alert dg-alert-error" style="margin-bottom:14px;">
                Verified KYC bank details are required before requesting a withdrawal.
                <a href="{{ route('user.kyc') }}" style="color:inherit;font-weight:700;text-decoration:underline;margin-left:6px;">Complete KYC now</a>
            </div>
        @endif

        <form method="POST" action="{{ route('user.withdrawal.store') }}">
            @csrf
            <div class="dg-form-group">
                <label class="dg-label" for="withdrawal-amount-input">Withdrawal Amount (INR ₹)</label>
                <input id="withdrawal-amount-input" name="amount" type="number" step="0.01" min="{{ \App\Services\DepositWithdrawalService::MIN_WITHDRAWAL }}" data-charge-rate="{{ $chargeRate }}" class="dg-input" value="{{ old('amount') }}" placeholder="Min ₹{{ number_format(\App\Services\DepositWithdrawalService::MIN_WITHDRAWAL) }}" required>
            </div>

            <div style="display:flex;justify-content:space-between;background:var(--dg-surface-2);padding:12px;border-radius:10px;border:1px solid var(--dg-border);margin-bottom:14px;font-size:13px;">
                <div>Service Charge ({{ $chargeRate }}%): <strong id="wd-fee-preview" style="color:var(--dg-warning);">₹0.00</strong></div>
                <div>Net Bank Payout: <strong id="wd-net-preview" style="color:var(--dg-success);">₹0.00</strong></div>
            </div>

            <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;" @disabled(!$kyc || $kyc->status !== 'Success')>Submit Withdrawal Request</button>
        </form>
    </div>

    <div class="dg-card">
        <div class="dg-card-header">
            <h2 class="dg-card-title">Verified Bank Account</h2>
        </div>
        @if($kyc)
            <div class="dg-table-wrap">
                <table class="dg-table">
                    <tbody>
                        <tr><td style="color:var(--dg-muted);">Bank Name</td><td>{{ $kyc->bank_name }}</td></tr>
                        <tr><td style="color:var(--dg-muted);">Account Holder</td><td>{{ $kyc->account_holder_name }}</td></tr>
                        <tr><td style="color:var(--dg-muted);">Account Number</td><td class="dg-mono">{{ $kyc->account_number }}</td></tr>
                        <tr><td style="color:var(--dg-muted);">IFSC</td><td class="dg-mono">{{ $kyc->ifsc_code }}</td></tr>
                        <tr><td style="color:var(--dg-muted);">UPI ID</td><td>{{ $kyc->upi_id }}</td></tr>
                    </tbody>
                </table>
            </div>
        @else
            <p style="color:var(--dg-muted);">No KYC record saved yet.</p>
        @endif
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Withdrawal History</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Gross Amount</th>
                    <th>5% Service Charge</th>
                    <th>Net Payout</th>
                    <th>Requested Date</th>
                    <th>Status</th>
                    <th>Admin Remark</th>
                </tr>
            </thead>
            <tbody>
                @forelse($withdrawals as $w)
                    <tr>
                        <td>{{ $withdrawals->count() - $loop->index }}</td>
                        <td>₹{{ number_format((float)$w->amount, 2) }}</td>
                        <td>₹{{ number_format((float)$w->service_charge, 2) }}</td>
                        <td><strong style="color:var(--dg-success);">₹{{ number_format((float)$w->net_amount, 2) }}</strong></td>
                        <td>{{ $w->requested_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                        <td>
                            <span class="dg-badge {{ $w->status === 'Success' ? 'dg-badge-success' : ($w->status === 'Rejected' ? 'dg-badge-danger' : 'dg-badge-warning') }}">{{ $w->status }}</span>
                        </td>
                        <td>{{ $w->admin_remark ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--dg-muted);padding:20px;">No withdrawal history yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
