@extends('layouts.app')
@section('title', 'Admin Deposits Queue')
@section('breadcrumb', 'Deposits')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Pending Review</div>
        <div class="dg-stat-value" style="color:var(--dg-warning);">{{ $pendingCount }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Total Approved (INR Equivalent)</div>
        <div class="dg-stat-value accent">₹{{ number_format($approvedTotal, 2) }}</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Payment Receiving Details</h2>
            <p class="dg-card-subtitle">What members see on their Deposits page. Upload a new QR only if you want to replace the current one.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.deposits.payment-details') }}" enctype="multipart/form-data">
        @csrf
        <div class="dg-grid dg-grid-2">
            <div class="dg-pay-box">
                <h3 class="dg-pay-box-title">UPI (INR)</h3>
                <div class="dg-form-group">
                    <label class="dg-label" for="upi_id">UPI ID</label>
                    <input id="upi_id" name="upi_id" type="text" class="dg-input" value="{{ old('upi_id', $upiId) }}" required>
                </div>
                <div class="dg-pay-qr-row">
                    <img src="{{ asset($upiQrPath) }}" alt="Current UPI QR" class="dg-pay-qr" data-qr-preview="upi_qr">
                    <div class="dg-form-group" style="flex:1;margin-bottom:0;">
                        <label class="dg-label" for="upi_qr">Upload new UPI QR code</label>
                        <input id="upi_qr" name="upi_qr" type="file" class="dg-input" accept="image/png,image/jpeg,image/webp">
                        <div class="dg-pay-hint">JPG, PNG or WEBP · up to 5 MB</div>
                    </div>
                </div>
            </div>
            <div class="dg-pay-box">
                <h3 class="dg-pay-box-title">USDT (BEP-20)</h3>
                <div class="dg-form-group">
                    <label class="dg-label" for="bep20_address">USDT BEP-20 Wallet Address</label>
                    <input id="bep20_address" name="bep20_address" type="text" class="dg-input dg-mono" value="{{ old('bep20_address', $bep20Address) }}" pattern="0x[a-fA-F0-9]{40}" title="0x followed by 40 letters/numbers" required>
                </div>
                <div class="dg-pay-qr-row">
                    <img src="{{ $bep20QrSrc }}" alt="Current USDT QR" class="dg-pay-qr" data-qr-preview="bep20_qr">
                    <div class="dg-form-group" style="flex:1;margin-bottom:0;">
                        <label class="dg-label" for="bep20_qr">Upload new USDT QR scanner</label>
                        <input id="bep20_qr" name="bep20_qr" type="file" class="dg-input" accept="image/png,image/jpeg,image/webp">
                        <div class="dg-pay-hint">
                            @if ($bep20QrUploaded)
                                Showing your uploaded QR.
                            @else
                                Auto-generated from the wallet address above (always matches it).
                            @endif
                            Optional upload: JPG, PNG or WEBP · up to 5 MB
                        </div>
                        @if ($bep20QrUploaded)
                            <label class="dg-pay-hint" style="display:flex;align-items:center;gap:6px;margin-top:6px;cursor:pointer;">
                                <input type="checkbox" name="bep20_qr_auto" value="1"> Remove uploaded image and use the QR generated from the address
                            </label>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <button type="submit" class="dg-btn dg-btn-primary">Save Payment Details</button>
    </form>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Deposit Requests (UPI &amp; USDT BEP-20)</h2>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('admin.deposits') }}" class="dg-btn dg-btn-sm {{ !$statusFilter ? 'dg-btn-primary' : 'dg-btn-secondary' }}">All</a>
            <a href="{{ route('admin.deposits', ['status' => 'Pending']) }}" class="dg-btn dg-btn-sm {{ $statusFilter === 'Pending' ? 'dg-btn-primary' : 'dg-btn-secondary' }}">Pending</a>
            <a href="{{ route('admin.deposits', ['status' => 'Success']) }}" class="dg-btn dg-btn-sm {{ $statusFilter === 'Success' ? 'dg-btn-primary' : 'dg-btn-secondary' }}">Success</a>
            <a href="{{ route('admin.deposits', ['status' => 'Rejected']) }}" class="dg-btn dg-btn-sm {{ $statusFilter === 'Rejected' ? 'dg-btn-primary' : 'dg-btn-secondary' }}">Rejected</a>
        </div>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Member</th>
                    <th>Method</th>
                    <th>UTR / TxID</th>
                    <th>Amount</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th>Admin Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deposits as $dep)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($deposits, $loop->index) }}</td>
                        <td><strong>{{ $dep->user_name }}</strong><br><span class="dg-mono" style="font-size:11.5px;color:var(--dg-muted);">{{ $dep->user_id }}</span></td>
                        <td><span class="dg-badge dg-badge-info">{{ $dep->method }}</span></td>
                        <td class="dg-mono">{{ $dep->utr_no }}</td>
                        <td><strong>₹{{ number_format((float)$dep->inr_equivalent, 2) }}</strong>
                            @if($dep->currency !== 'INR')
                                <div style="font-size:11px;color:var(--dg-muted);">${{ number_format((float)$dep->amount, 2) }} USD</div>
                            @endif
                        </td>
                        <td>{{ $dep->submitted_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        <td><span class="dg-badge {{ $dep->status === 'Success' ? 'dg-badge-success' : ($dep->status === 'Rejected' ? 'dg-badge-danger' : 'dg-badge-warning') }}">{{ $dep->status }}</span></td>
                        <td>
                            @if($dep->status === 'Pending')
                                <form method="POST" action="{{ route('admin.deposits.review', $dep) }}" style="display:flex;gap:6px;flex-wrap:wrap;">
                                    @csrf
                                    <input name="admin_remark" type="text" class="dg-input" placeholder="Remark" style="width:120px;padding:5px 8px;font-size:12px;">
                                    <button type="submit" name="decision" value="approve" class="dg-btn dg-btn-success dg-btn-sm">Approve</button>
                                    <button type="submit" name="decision" value="reject" class="dg-btn dg-btn-danger dg-btn-sm">Reject</button>
                                </form>
                            @else
                                <span style="font-size:12px;color:var(--dg-muted);">{{ $dep->admin_remark ?? 'Reviewed' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--dg-muted);padding:20px;">No deposits found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $deposits->links() }}
</div>
@endsection

@push('scripts')
<script>
// Show the chosen QR image before saving.
document.querySelectorAll('input[type=file][name$="_qr"]').forEach(function (input) {
    input.addEventListener('change', function () {
        var img = document.querySelector('[data-qr-preview="' + input.name + '"]');
        if (img && input.files && input.files[0]) img.src = URL.createObjectURL(input.files[0]);
    });
});
</script>
@endpush
