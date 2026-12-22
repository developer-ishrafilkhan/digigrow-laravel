{{-- Countdown to the next 09:00 AM IST slot release. Needs $window from BookingWindowService::status();
     uses $openSlots or $openSlot when the page has them to say whether the current slot is sold out. --}}
@php
    $dgSlotOpen = isset($openSlots) ? $openSlots->isNotEmpty() : (isset($openSlot) ? (bool) $openSlot : true);
@endphp
<div class="dg-timer-card" aria-label="Next NFT slot release timer (IST)">
    <div class="dg-timer-left">
        <div class="dg-timer-head">
            <div class="dg-timer-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                </svg>
            </div>
            <div class="dg-timer-title-wrap">
                <div class="dg-timer-title-row">
                    <h2 class="dg-timer-title">NFT Booking (IST)</h2>
                    <span class="dg-timer-status-pill {{ $dgSlotOpen ? '' : 'closed' }}">
                        <span class="dg-timer-dot"></span>
                        {{ $dgSlotOpen ? 'Booking Open' : 'Sold Out · Next slot 09:00 AM' }}
                    </span>
                </div>
            </div>
        </div>
        <div class="dg-timer-schedule">
            <span class="dg-timer-chip">Booking <strong>Open 24 hours</strong></span>
            <span class="dg-timer-chip">Next slot <strong data-next-slot-after="{{ $window['next_release_at']->copy()->addDay()->format('d M, h:i A') }}">{{ $window['next_release_at']->format('d M, h:i A') }}</strong></span>
        </div>
    </div>
    <div class="dg-timer-right">
        <div class="dg-countdown-grid" data-countdown-seconds="{{ $window['seconds_remaining'] }}" title="Time until {{ $window['next_release_at']->format('d M, h:i A') }} IST">
            <div class="dg-cd-box"><span class="dg-cd-num" data-cd-days>--</span><span class="dg-cd-unit">Days</span></div>
            <span class="dg-cd-sep">:</span>
            <div class="dg-cd-box"><span class="dg-cd-num" data-cd-hours>--</span><span class="dg-cd-unit">Hrs</span></div>
            <span class="dg-cd-sep">:</span>
            <div class="dg-cd-box"><span class="dg-cd-num" data-cd-mins>--</span><span class="dg-cd-unit">Min</span></div>
            <span class="dg-cd-sep">:</span>
            <div class="dg-cd-box"><span class="dg-cd-num" data-cd-secs>--</span><span class="dg-cd-unit">Sec</span></div>
        </div>
        @if(!empty($timerSettingsUrl))
            <a href="{{ $timerSettingsUrl }}" class="dg-btn dg-btn-secondary dg-btn-sm">Timer Settings</a>
        @endif
    </div>
</div>
