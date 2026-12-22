<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * NFT booking is open around the clock (there is no closing hour any more).
 * The day still turns over at 09:00 AM IST: that is when the next slot opens if the
 * previous one has sold out, and every open page refreshes itself.
 */
class BookingWindowService
{
    public const TZ = 'Asia/Kolkata';

    /**
     * Status in India Standard Time (UTC+05:30). open_at / close_at are the current
     * booking day: the latest 09:00 AM and the next 09:00 AM (the next slot release time).
     */
    public function status(?CarbonInterface $reference = null): array
    {
        $now = $reference
            ? Carbon::instance($reference)->setTimezone(self::TZ)
            : Carbon::now(self::TZ);

        $startTime = Setting::getValue('booking_start_ist', '09:00:00');
        $dayStart = Carbon::parse($now->toDateString().' '.$startTime, self::TZ);
        if ($now->lt($dayStart)) {
            $dayStart->subDay();
        }
        $nextRelease = $dayStart->copy()->addDay();

        return [
            'is_open' => true,
            'now_ist' => $now,
            'open_at' => $dayStart,
            'close_at' => $nextRelease,
            'next_release_at' => $nextRelease,
            'open_label' => $dayStart->format('d M Y, H:i:s'),
            'close_label' => $nextRelease->format('d M Y, H:i:s'),
            'seconds_remaining' => max(0, (int) $now->diffInSeconds($nextRelease)),
            'start_time_ist' => $startTime,
            'last_synced_at' => Setting::getValue('timer_synced_at'),
        ];
    }

    public function syncTimer(?CarbonInterface $now = null): void
    {
        $ts = $now
            ? Carbon::instance($now)->setTimezone(self::TZ)->toDateTimeString()
            : Carbon::now(self::TZ)->toDateTimeString();

        Setting::setValue('timer_synced_at', $ts);
    }
}
