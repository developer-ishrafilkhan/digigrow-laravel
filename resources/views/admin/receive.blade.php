@extends('layouts.app')
@section('title', 'Admin Maturity Receive')
@section('breadcrumb', 'Maturity Receive')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Global Maturity Receive Ledger</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Receiver</th>
                    <th>Origin Slot</th>
                    <th>Matured At Slot</th>
                    <th>Principal + Bonus</th>
                    <th>Level + Rewards</th>
                    <th>Total Credited</th>
                    <th>Paid At</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payouts as $p)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($payouts, $loop->index) }}</td>
                        <td><strong>{{ $p->user_name }}</strong> <span class="dg-mono">({{ $p->user_id }})</span></td>
                        <td class="dg-mono">{{ str_pad((string)$p->origin_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td class="dg-mono">{{ str_pad((string)$p->maturity_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td>₹{{ number_format((float)$p->principal_amount + (float)$p->self_bonus_amount, 2) }}</td>
                        <td>₹{{ number_format((float)$p->level_income_released + (float)$p->rewards_released, 2) }}</td>
                        <td><strong style="color:var(--dg-success);">₹{{ number_format((float)$p->total_credited, 2) }}</strong></td>
                        <td>{{ $p->paid_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--dg-muted);padding:20px;">No records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payouts->links() }}
</div>
@endsection
