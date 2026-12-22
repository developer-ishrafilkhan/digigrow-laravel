@extends('layouts.app')
@section('title', 'All NFT Purchases')
@section('breadcrumb', 'Buy NFT History')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Platform NFT Purchase Ledger ({{ $purchases->total() }})</h2>
        </div>
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input name="slot" type="number" class="dg-input" value="{{ $slotFilter }}" placeholder="Slot #" style="width:100px;">
            <input name="q" type="text" class="dg-input" value="{{ $search }}" placeholder="Buyer ID or Name" style="width:200px;">
            <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Filter</button>
        </form>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Buyer</th>
                    <th>Slot</th>
                    <th>NFTs</th>
                    <th>Amount</th>
                    <th>Maturity Slot</th>
                    <th>Purchased (IST)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchases as $p)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($purchases, $loop->index) }}</td>
                        <td><strong>{{ $p->user_name }}</strong><br><span class="dg-mono" style="font-size:11.5px;color:var(--dg-muted);">{{ $p->user_id }}</span></td>
                        <td class="dg-mono">{{ $p->slot_code }}</td>
                        <td><strong>{{ $p->quantity }}</strong> <span style="color:var(--dg-muted);font-size:12px;">({{ $p->nft_range }})</span></td>
                        <td>₹{{ number_format((float)$p->total_amount, 2) }}</td>
                        <td class="dg-mono">{{ str_pad((string)$p->maturity_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $p->purchased_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        <td><span class="dg-badge {{ $p->status === 'Matured' ? 'dg-badge-success' : 'dg-badge-info' }}">{{ $p->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $purchases->links() }}
</div>
@endsection
