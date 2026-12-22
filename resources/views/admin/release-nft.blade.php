@extends('layouts.app')
@section('title', 'Release NFT Slots')
@section('breadcrumb', 'Release NFT')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">Release New NFT Slot(s)</h2>
                <p class="dg-card-subtitle">
                    Next slot to create: <strong class="dg-mono">{{ str_pad((string)$nextSlotNumber, 7, '0', STR_PAD_LEFT) }}</strong>
                    · {{ number_format($nextSlotCapacity) }} NFTs (₹{{ number_format($nextSlotCapacity * $nftPrice, 0) }})
                </p>
            </div>
            <span class="dg-badge {{ $autoRelease ? 'dg-badge-success' : 'dg-badge-muted' }}">
                09:00 AM Auto-Open: {{ $autoRelease ? 'ON' : 'OFF' }}
            </span>
        </div>

        <form method="POST" action="{{ route('admin.release-nft.store') }}">
            @csrf
            <div class="dg-form-group">
                <label class="dg-label">Release Mode</label>
                <select name="mode" class="dg-select">
                    <option value="manual">Manual Fixed Quantity Release</option>
                    <option value="auto">Automatic Sequence Release</option>
                </select>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Number of Slots to Release</label>
                <input name="slots_count" type="number" min="1" max="20" value="1" class="dg-input" required>
            </div>
            <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;">Release NFT Slot(s)</button>
        </form>
    </div>

    <div class="dg-card">
        <div class="dg-card-header">
            <h2 class="dg-card-title">Recent Release Log</h2>
        </div>
        <div class="dg-table-wrap">
            <table class="dg-table">
                <thead>
                    <tr>
                        <th>Mode</th>
                        <th>Slots</th>
                        <th>Range</th>
                        <th>Admin</th>
                        <th>Released (IST)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($releases as $rel)
                        <tr>
                            <td><span class="dg-badge dg-badge-info">{{ strtoupper($rel->mode) }}</span></td>
                            <td>{{ $rel->slots_created }}</td>
                            <td class="dg-mono">{{ $rel->slot_range }}</td>
                            <td class="dg-mono">{{ $rel->admin_id }}</td>
                            <td>{{ $rel->released_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Active &amp; Completed NFT Slots</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>Slot</th>
                    <th>Capacity</th>
                    <th>Sold</th>
                    <th>Available</th>
                    <th>Matures Slot</th>
                    <th>Status</th>
                    <th>Released At</th>
                </tr>
            </thead>
            <tbody>
                @foreach($slots as $s)
                    <tr>
                        <td class="dg-mono"><strong>{{ $s->slot_code }}</strong></td>
                        <td>{{ $s->total_nfts }}</td>
                        <td>{{ $s->sold_nfts }}</td>
                        <td><strong>{{ $s->available_nfts }}</strong></td>
                        <td class="dg-mono">{{ str_pad((string)($s->slot_number + 3), 7, '0', STR_PAD_LEFT) }}</td>
                        <td><span class="dg-badge {{ $s->status === 'Open' ? 'dg-badge-success' : 'dg-badge-muted' }}">{{ $s->status }}</span></td>
                        <td>{{ $s->released_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Master 90-Slot Schedule (Increments every 3 Slots · S+3 Maturity)</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>Slot #</th>
                    <th>NFTs per Slot</th>
                    <th>Slot Amount (₹)</th>
                    <th>Matures After Sellout (Slot)</th>
                    <th>Return per NFT (110%)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($schedules as $sc)
                    <tr>
                        <td>Slot {{ $sc->slot_number }}</td>
                        <td><strong>{{ number_format($sc->nfts_per_slot) }} NFTs</strong></td>
                        <td><strong>₹{{ number_format($sc->nfts_per_slot * $nftPrice, 0) }}</strong></td>
                        <td>Slot {{ $sc->matures_at_slot }}</td>
                        <td>₹{{ number_format((float)$sc->return_per_nft, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $schedules->links() }}
</div>
@endsection
