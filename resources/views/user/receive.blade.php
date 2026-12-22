@extends('layouts.app')
@section('title', 'Maturity Receive History')
@section('breadcrumb', 'Payment Details · Receive')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Receive History (Matured NFTs)</h2>
            <p class="dg-card-subtitle">Principal + 10% self bonus credited from maturity-slot buyers</p>
        </div>
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input name="q" type="text" class="dg-input" value="{{ $search }}" placeholder="Contributor, ID, slot" style="width:190px;">
            <input name="from" type="date" class="dg-input" value="{{ $from }}" style="width:auto;">
            <input name="to" type="date" class="dg-input" value="{{ $to }}" style="width:auto;">
            <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Filter</button>
        </form>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Origin Slot</th>
                    <th>Maturity Slot</th>
                    <th>Share Amount</th>
                    <th>Sender / Contributor Details</th>
                    <th>Status</th>
                    <th>Date / Time</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($records, $loop->index) }}</td>
                        <td class="dg-mono">{{ str_pad((string)$rec->origin_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td class="dg-mono">{{ str_pad((string)$rec->maturity_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td><strong style="color:var(--dg-success);">₹{{ number_format((float)$rec->amount, 2) }}</strong></td>
                        <td><span class="dg-mono">{{ $rec->contributor_user_id }}</span> – {{ $rec->contributor_name }}</td>
                        <td><span class="dg-badge dg-badge-success">{{ $rec->status }}</span></td>
                        <td>{{ $rec->allocated_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--dg-muted);padding:20px;">No maturity receive records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</div>
@endsection
