{{-- Shown once right after a successful NFT purchase. Needs $receipt from App\Support\NftPurchaseReceipt. --}}
<div class="dg-modal-backdrop open" id="dg-nft-bought" role="dialog" aria-modal="true" aria-labelledby="dg-nft-bought-title">
    <div class="dg-modal dg-reg-modal">
        <button type="button" class="dg-reg-x" data-nft-bought-close aria-label="Close">×</button>
        <div class="dg-reg-check dg-pop-in" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <h3 id="dg-nft-bought-title" style="margin:0 0 4px;font-size:19px;">NFT Purchased Successfully!</h3>
        <p style="margin:0 0 16px;color:var(--dg-muted);font-size:13.5px;">
            {{ $receipt['quantity'] }} NFT{{ $receipt['quantity'] > 1 ? 's' : '' }} booked in Slot {{ $receipt['slot_code'] }}.
        </p>

        <dl class="dg-reg-details">
            <div><dt>Slot No.</dt><dd class="dg-mono">{{ $receipt['slot_code'] }}</dd></div>
            <div><dt>NFTs</dt><dd>{{ $receipt['quantity'] }}@if($receipt['nft_numbers']) <span style="color:var(--dg-muted);font-weight:600;">({{ $receipt['nft_numbers'] }})</span>@endif</dd></div>
            <div><dt>Amount Paid</dt><dd>₹{{ number_format($receipt['amount'], 2) }}</dd></div>
            @if($receipt['maturity_slot'])
                <div><dt>Matures at Slot</dt><dd class="dg-mono">{{ $receipt['maturity_slot'] }}</dd></div>
            @endif
            <div><dt>Return on Maturity</dt><dd style="color:var(--dg-success);">₹{{ number_format($receipt['expected_return'], 2) }}</dd></div>
            <div><dt>E-Wallet Balance</dt><dd>₹{{ number_format($receipt['balance'], 2) }}</dd></div>
        </dl>

        @if($receipt['payouts'] > 0)
            <div class="dg-alert dg-alert-success" style="margin:-6px 0 16px;text-align:left;">
                This purchase completed the slot: {{ $receipt['payouts'] }} maturity payout(s) were credited automatically.
            </div>
        @endif

        <div class="dg-reg-actions">
            <a href="{{ $receipt['history_url'] }}" class="dg-btn dg-btn-secondary">View NFT History</a>
            <button type="button" class="dg-btn dg-btn-primary" data-nft-bought-close>OK</button>
        </div>
    </div>
</div>
<script>
(function () {
    var box = document.getElementById('dg-nft-bought');
    if (!box) { return; }
    function close() { box.classList.remove('open'); }
    box.querySelectorAll('[data-nft-bought-close]').forEach(function (b) { b.addEventListener('click', close); });
    box.addEventListener('click', function (e) { if (e.target === box) { close(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
    var ok = box.querySelector('.dg-btn-primary');
    if (ok) { ok.focus(); }
})();
</script>
