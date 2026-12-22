@extends('layouts.app')
@section('title', 'Admin Withdrawals')
@section('breadcrumb', 'Wallet Sell · Withdrawals')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Pending Withdrawals</div>
        <div class="dg-stat-value" style="color:var(--dg-warning);">{{ $pendingCount }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Total Net Paid Out</div>
        <div class="dg-stat-value accent">₹{{ number_format($totalNetSettled, 2) }}</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Member Bank Withdrawal Requests (5% Fee Deducted)</h2>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Member</th>
                    <th>Gross</th>
                    <th>5% Fee</th>
                    <th>Net Payout</th>
                    <th>Bank Snapshot</th>
                    <th>Requested</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($withdrawals as $w)
                    <tr>
                        <td>#{{ $w->id }}</td>
                        <td><strong>{{ $w->member_name }}</strong><br><span class="dg-mono" style="font-size:11.5px;color:var(--dg-muted);">{{ $w->user_id }}</span></td>
                        <td>₹{{ number_format((float)$w->amount, 2) }}</td>
                        <td>₹{{ number_format((float)$w->service_charge, 2) }}</td>
                        <td><strong style="color:var(--dg-success);">₹{{ number_format((float)$w->net_amount, 2) }}</strong></td>
                        <td style="font-size:11.5px;">
                            @if(is_array($w->kyc_snapshot))
                                {{ $w->kyc_snapshot['bank_name'] ?? '' }} · <span class="dg-mono">{{ $w->kyc_snapshot['account_number'] ?? '' }}</span><br>
                                IFSC: {{ $w->kyc_snapshot['ifsc_code'] ?? '' }} · UPI: {{ $w->kyc_snapshot['upi_id'] ?? '' }}
                            @else
                                Legacy verified payout
                            @endif
                        </td>
                        <td>{{ $w->requested_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        <td><span class="dg-badge {{ $w->status === 'Success' ? 'dg-badge-success' : ($w->status === 'Rejected' ? 'dg-badge-danger' : 'dg-badge-warning') }}">{{ $w->status }}</span></td>
                        <td>
                            @if($w->status === 'Pending')
                                <form method="POST" action="{{ route('admin.withdrawals.review', $w) }}" style="display:flex;gap:5px;flex-wrap:wrap;">
                                    @csrf
                                    <input name="admin_remark" type="text" class="dg-input" placeholder="UTR / Note" style="width:110px;padding:5px 8px;font-size:12px;">
                                    <button type="submit" name="decision" value="approve" class="dg-btn dg-btn-success dg-btn-sm">Mark Paid</button>
                                    <button type="submit" name="decision" value="reject" class="dg-btn dg-btn-danger dg-btn-sm">Reject &amp; Refund</button>
                                </form>
                            @else
                                <span style="font-size:12px;color:var(--dg-muted);">{{ $w->admin_remark ?? 'Settled' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;color:var(--dg-muted);padding:20px;">No withdrawal requests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $withdrawals->links() }}
</div>
@endsection
