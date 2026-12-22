@extends('layouts.app')
@section('title', 'Admin KYC Verification')
@section('breadcrumb', 'Wallet Sell · KYC')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">KYC Bank &amp; UPI Verification Queue</h2>
            <p class="dg-card-subtitle">Verifying changes member KYC status to Success and unlocks withdrawals</p>
        </div>
        <span class="dg-badge dg-badge-warning">{{ $pendingCount }} Pending Review</span>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Bank Name</th>
                    <th>Account Holder</th>
                    <th>Account No.</th>
                    <th>IFSC Code</th>
                    <th>UPI ID</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th>Review</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kycs as $k)
                    <tr>
                        <td><strong>{{ $k->user_name }}</strong><br><span class="dg-mono" style="font-size:11.5px;color:var(--dg-muted);">{{ $k->user_id }} · {{ $k->email }}</span></td>
                        <td>{{ $k->bank_name }}</td>
                        <td>{{ $k->account_holder_name }}</td>
                        <td class="dg-mono">{{ $k->account_number }}</td>
                        <td class="dg-mono">{{ $k->ifsc_code }}</td>
                        <td>{{ $k->upi_id }}</td>
                        <td>{{ $k->submitted_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        <td><span class="dg-badge {{ $k->status === 'Success' ? 'dg-badge-success' : ($k->status === 'Rejected' ? 'dg-badge-danger' : 'dg-badge-warning') }}">{{ $k->status }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('admin.kyc.review', $k) }}" style="display:flex;gap:5px;">
                                @csrf
                                <button type="submit" name="decision" value="approve" class="dg-btn dg-btn-success dg-btn-sm">Verify</button>
                                <button type="submit" name="decision" value="reject" class="dg-btn dg-btn-danger dg-btn-sm">Reject</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;color:var(--dg-muted);padding:20px;">No KYC submissions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $kycs->links() }}
</div>
@endsection
