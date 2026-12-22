@extends('layouts.app')
@section('title', 'NFT History')
@section('breadcrumb', 'NFT · Buy NFT History')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">NFT Purchase &amp; Maturity History</h2>
            <p class="dg-card-subtitle">Slot-wise capital, maturity bonus (+10%), bound level income &amp; reward payout tracking</p>
        </div>
        <a href="{{ route('user.dashboard') }}#buy-nft" class="dg-btn dg-btn-primary dg-btn-sm">Buy More NFTs</a>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Slot No.</th>
                    <th>NFTs</th>
                    <th>Amount</th>
                    <th>NFT Purchase Date</th>
                    <th>Maturity Slot</th>
                    <th>Maturity Bonus (10%)</th>
                    <th>Total Return (110%)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $p)
                    @php
                        $expectedReturn = (float)$p->total_amount + (float)$p->self_bonus_amount;
                    @endphp
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($purchases, $loop->index) }}</td>
                        <td class="dg-mono">{{ $p->slot_code }}</td>
                        <td><strong>{{ $p->quantity }}</strong> <span style="color:var(--dg-muted);font-size:12px;">({{ $p->nft_range }})</span></td>
                        <td>₹{{ number_format((float)$p->total_amount, 2) }}</td>
                        <td>{{ $p->purchased_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
                        <td class="dg-mono">{{ str_pad((string)$p->maturity_slot_number, 7, '0', STR_PAD_LEFT) }}</td>
                        <td style="color:var(--dg-success);">+₹{{ number_format((float)$p->self_bonus_amount, 2) }}</td>
                        <td><strong>₹{{ number_format($expectedReturn, 2) }}</strong></td>
                        <td>
                            <span class="dg-badge {{ $p->status === 'Matured' ? 'dg-badge-success' : 'dg-badge-info' }}">{{ $p->status }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;color:var(--dg-muted);padding:20px;">No NFT purchases yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $purchases->links() }}
</div>
@endsection
