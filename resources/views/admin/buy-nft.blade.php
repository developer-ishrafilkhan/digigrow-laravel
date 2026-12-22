@extends('layouts.app')
@section('title', 'Admin Buy NFT')
@section('breadcrumb', 'Admin · Buy NFT')

@section('content')
@include('partials.timer-card')

<div class="dg-card" style="max-width:600px;">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Purchase NFT (Administrator Account)</h2>
            <p class="dg-card-subtitle">Balance: ₹{{ number_format((float)$user->ewallet_balance, 2) }} · ₹{{ number_format($nftPrice, 0) }} / NFT</p>
        </div>
    </div>

    @if($openSlots->isNotEmpty())
        <form method="POST" action="{{ route('admin.buy-nft.store') }}">
            @csrf
            <div class="dg-form-group">
                <label class="dg-label">Open Slot</label>
                <select name="slot_number" class="dg-select">
                    @foreach($openSlots as $s)
                        <option value="{{ $s->slot_number }}">Slot {{ $s->slot_code }} ({{ $s->available_nfts }} / {{ $s->total_nfts }} left)</option>
                    @endforeach
                </select>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Quantity</label>
                <input name="quantity" type="number" min="1" max="10" value="1" class="dg-input" required>
            </div>
            <button type="submit" class="dg-btn dg-btn-primary">Execute Admin NFT Purchase</button>
        </form>
    @else
        <div class="dg-alert dg-alert-info">No open slots currently released. <a href="{{ route('admin.release-nft') }}">Release a new slot</a>.</div>
    @endif
</div>
@endsection
