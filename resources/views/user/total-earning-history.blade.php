@extends('layouts.app')
@section('title', 'Total Earning History')
@section('breadcrumb', 'Total Earning History')

@section('content')
<div class="dg-stat-card" style="margin-bottom:4px;">
    <div class="dg-stat-label">Total Credited to E-Wallet</div>
    <div class="dg-stat-value accent">₹{{ number_format($totalWalletCredits, 2) }}</div>
    <div class="dg-stat-sub">Daily breakdown in India Standard Time (IST)</div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Daily E-Wallet Credits (IST)</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>IST Date</th>
                    <th>Entries</th>
                    <th>Sources</th>
                    <th>Total Credited</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dailyRows as $row)
                    <tr>
                        <td>{{ $dailyRows->count() - $loop->index }}</td>
                        <td><strong>{{ $row['date'] }}</strong></td>
                        <td>{{ $row['count'] }}</td>
                        <td style="color:var(--dg-muted);">{{ $row['types'] }}</td>
                        <td style="font-weight:700;color:var(--dg-success);">+₹{{ number_format($row['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:var(--dg-muted);padding:20px;">No credited earnings yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Maturity Settlement Releases</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Origin Slot</th>
                    <th>Matured At Slot</th>
                    <th>NFTs</th>
                    <th>Principal</th>
                    <th>Self Bonus (10%)</th>
                    <th>Level Released</th>
                    <th>Rewards Released</th>
                    <th>Total Credited</th>
                    <th>Paid At</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payouts as $p)
                    <tr>
                        <td>{{ $payouts->count() - $loop->index }}</td>
                        <td class="dg-mono">{{ str_pad((string)$p->origin_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td class="dg-mono">{{ str_pad((string)$p->maturity_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $p->nft_count }}</td>
                        <td>₹{{ number_format((float)$p->principal_amount, 2) }}</td>
                        <td>₹{{ number_format((float)$p->self_bonus_amount, 2) }}</td>
                        <td>₹{{ number_format((float)$p->level_income_released, 2) }}</td>
                        <td>₹{{ number_format((float)$p->rewards_released, 2) }}</td>
                        <td style="font-weight:700;color:var(--dg-success);">₹{{ number_format((float)$p->total_credited, 2) }}</td>
                        <td>{{ $p->paid_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;color:var(--dg-muted);padding:20px;">No NFTs have matured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
