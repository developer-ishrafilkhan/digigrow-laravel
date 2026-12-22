{{-- NFT purchase form: released slots, quantity and Buy button. Needs $openSlots, $minBuy, $maxBuy,
     $nftPrice and $window. Shared by the Buy NFT page and the member dashboard.
     When everything is sold out the card looks the same and shows the latest slot with 0 available;
     NftPurchaseService refuses a purchase from a sold-out slot. --}}
@php
    $displaySlots = $openSlots->isNotEmpty()
        ? $openSlots
        : \App\Models\NftSlot::query()->orderByDesc('slot_number')->limit(1)->get();
@endphp
@if($displaySlots->isNotEmpty())
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;" data-slot-card data-nft-open-slots="{{ $openSlots->pluck('slot_number')->implode(',') }}">
        @foreach($displaySlots as $slot)
            <dl class="dg-slot-info" data-slot="{{ $slot->slot_number }}">
                <div><dt>SLOT NO</dt><dd class="dg-mono" data-slot-code>{{ $slot->slot_code }}</dd></div>
                <div><dt>Total NFT</dt><dd data-slot-total>{{ $slot->total_nfts }}</dd></div>
                <div class="dg-slot-info-avail"><dt>Available NFT</dt><dd data-nft-avail="{{ $slot->slot_number }}">{{ $slot->available_nfts }}</dd></div>
            </dl>
        @endforeach
    </div>

    <form method="POST" action="{{ route('user.buy-nft.store') }}" data-queue-url="{{ URL::signedRoute('nft.queue', ['m' => auth()->user()?->user_id], absolute: false) }}">
        @csrf
        <div class="dg-form-group">
            <label class="dg-label">Select Released Slot</label>
            <select name="slot_number" class="dg-select" required>
                @foreach($displaySlots as $slot)
                    <option value="{{ $slot->slot_number }}" data-nft-option="{{ $slot->slot_number }}">
                        Slot {{ $slot->slot_code }} — Available {{ $slot->available_nfts }} / {{ $slot->total_nfts }} (Matures at {{ str_pad((string)($slot->slot_number + 3), 7, '0', STR_PAD_LEFT) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="dg-form-group">
            <label class="dg-label">Quantity of NFTs <span style="font-weight:500;color:var(--dg-muted);">(max {{ $maxBuy }} per purchase · buy again anytime)</span></label>
            <select name="quantity" class="dg-select" required>
                @for($q = $minBuy; $q <= $maxBuy; $q++)
                    <option value="{{ $q }}">{{ $q }} NFT{{ $q > 1 ? 's' : '' }} · ₹{{ number_format($q * $nftPrice, 0) }}</option>
                @endfor
            </select>
        </div>

        <button type="submit" class="dg-btn dg-btn-primary dg-buy-now-btn">Buy NFT Now</button>
        <div class="dg-alert" data-buy-message role="status" style="margin:12px 0 0;" hidden></div>
    </form>
@else
    <div class="dg-alert dg-alert-info">No slot has been released yet.</div>
@endif
