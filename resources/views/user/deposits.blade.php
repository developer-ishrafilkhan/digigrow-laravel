@extends('layouts.app')
@section('title', 'Deposits')
@section('breadcrumb', 'Deposits')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">UPI Deposit (INR)</h2>
                <p class="dg-card-subtitle">India Instant Payment · Scan QR &amp; submit UTR</p>
            </div>
            <span class="dg-badge dg-badge-info">UPI ID: {{ $upiId }}</span>
        </div>

        <div style="text-align:center;margin-bottom:16px;">
            <img src="{{ asset($upiQrPath) }}" alt="UPI QR" style="max-width:190px;border-radius:12px;border:2px solid var(--dg-border-strong);background:#fff;padding:6px;">
        </div>

        <form method="POST" action="{{ route('user.deposits.store') }}">
            @csrf
            <input type="hidden" name="method" value="UPI">
            <div class="dg-form-group">
                <label class="dg-label">UTR / Reference Number</label>
                <input name="utr_no" type="text" class="dg-input" placeholder="12-digit UTR number" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Deposit Amount (INR ₹)</label>
                <input name="amount" type="number" step="0.01" min="1" class="dg-input" placeholder="1000" required>
            </div>
            <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;">Submit UPI Deposit</button>
        </form>
    </div>

    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">USDT (BEP-20 Network)</h2>
                <p class="dg-card-subtitle">1 USDT = ₹{{ number_format($usdtRate, 2) }} INR credit on approval</p>
            </div>
        </div>

        <div style="text-align:center;margin-bottom:12px;">
            <img src="{{ $bep20QrSrc }}" alt="BEP20 QR" style="max-width:170px;border-radius:12px;border:2px solid var(--dg-border-strong);background:#fff;padding:6px;">
        </div>
        <div style="background:var(--dg-surface-2);padding:10px 12px;border-radius:9px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;gap:8px;">
            <span class="dg-mono" style="word-break:break-all;font-size:12px;">{{ $bep20Address }}</span>
            <button type="button" class="dg-btn dg-btn-secondary dg-btn-sm" data-copy-text="{{ $bep20Address }}">Copy</button>
        </div>

        <form method="POST" action="{{ route('user.deposits.store') }}">
            @csrf
            <input type="hidden" name="method" value="USDT_BEP20">
            <div class="dg-form-group">
                <label class="dg-label">BEP-20 TxID / Hash</label>
                <input name="utr_no" type="text" class="dg-input" placeholder="0x..." required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Deposit Amount (USD $)</label>
                <input name="amount" type="number" step="0.01" min="1" class="dg-input" placeholder="25" required>
            </div>
            <button type="submit" class="dg-btn dg-btn-secondary" style="width:100%;">Submit BEP-20 Deposit</button>
        </form>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">UPI Deposit History</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>UTR No.</th>
                    <th>Amount</th>
                    <th>Remark</th>
                    <th>Submitted Date</th>
                    <th>Status</th>
                    <th>Approved / Reviewed</th>
                    <th>Admin Remark</th>
                </tr>
            </thead>
            <tbody>
                @forelse($upiDeposits as $dep)
                    <tr>
                        <td>{{ $upiDeposits->count() - $loop->index }}</td>
                        <td class="dg-mono">{{ $dep->utr_no }}</td>
                        <td><strong>₹{{ number_format((float)$dep->inr_equivalent, 2) }}</strong></td>
                        <td>{{ $dep->remark }}</td>
                        <td>{{ $dep->submitted_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                        <td>
                            <span class="dg-badge {{ $dep->status === 'Success' ? 'dg-badge-success' : ($dep->status === 'Rejected' ? 'dg-badge-danger' : 'dg-badge-warning') }}">
                                {{ $dep->status }}
                            </span>
                        </td>
                        <td>{{ $dep->reviewed_at ? $dep->reviewed_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') : '—' }}</td>
                        <td>{{ $dep->admin_remark ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--dg-muted);padding:18px;">No UPI deposits submitted yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">USDT (BEP-20) Deposit History</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>TxID</th>
                    <th>USD Amount</th>
                    <th>INR Value</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Admin Remark</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usdtDeposits as $dep)
                    <tr>
                        <td>{{ $usdtDeposits->count() - $loop->index }}</td>
                        <td class="dg-mono">{{ $dep->utr_no }}</td>
                        <td>${{ number_format((float)$dep->amount, 2) }}</td>
                        <td>₹{{ number_format((float)$dep->inr_equivalent, 2) }}</td>
                        <td>{{ $dep->submitted_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                        <td>
                            <span class="dg-badge {{ $dep->status === 'Success' ? 'dg-badge-success' : ($dep->status === 'Rejected' ? 'dg-badge-danger' : 'dg-badge-warning') }}">
                                {{ $dep->status }}
                            </span>
                        </td>
                        <td>{{ $dep->admin_remark ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--dg-muted);padding:18px;">No USDT deposits submitted yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
