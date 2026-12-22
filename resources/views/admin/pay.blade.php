@extends('layouts.app')
@section('title', 'Admin Maturity Pay')
@section('breadcrumb', 'Maturity Pay')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Maturity Contributor Allocations (Pay Ledger)</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Origin Slot</th>
                    <th>Maturity Slot</th>
                    <th>Contributor</th>
                    <th>Receiver</th>
                    <th>Share Amount</th>
                    <th>Status</th>
                    <th>Date (IST)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($allocations as $a)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($allocations, $loop->index) }}</td>
                        <td class="dg-mono">{{ str_pad((string)$a->origin_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td class="dg-mono">{{ str_pad((string)$a->maturity_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $a->contributor_name }} <span class="dg-mono" style="color:var(--dg-muted);">({{ $a->contributor_user_id }})</span></td>
                        <td>{{ $a->receiver_name }} <span class="dg-mono" style="color:var(--dg-muted);">({{ $a->receiver_user_id }})</span></td>
                        <td><strong>₹{{ number_format((float)$a->amount, 2) }}</strong></td>
                        <td><span class="dg-badge dg-badge-success">{{ $a->status }}</span></td>
                        <td>{{ $a->allocated_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--dg-muted);padding:20px;">No allocations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $allocations->links() }}
</div>
@endsection
