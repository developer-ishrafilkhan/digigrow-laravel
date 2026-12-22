<?php

namespace App\Support;

/**
 * Waiting line for the 09:00 AM rush, like a ticket counter: members get a turn in the order they pressed Buy,
 * 15 turns per second. They wait on their own phone, so waiting costs no PHP process and no database connection.
 *
 * The line is one small file. It only spreads the load: NftPurchaseService still decides who gets an NFT.
 */
class BuyQueue
{
    public const PER_SECOND = 15;

    /** @return array{wait_ms:int, number:int} milliseconds until the member's turn and their place in the line */
    public static function take(string $memberId): array
    {
        $go = ['wait_ms' => 0, 'number' => 1];
        $file = @fopen(storage_path(app()->runningUnitTests() ? 'framework/testing/buy-queue.json' : 'framework/buy-queue.json'), 'c+');
        if (! $file) {
            return $go;
        }

        try {
            if (! flock($file, LOCK_EX)) {
                return $go;
            }
            $now = now()->getPreciseTimestamp(3);
            $turns = json_decode((string) stream_get_contents($file), true);
            // Keep turns still to come; one far ahead can only come from a clock change or a damaged file.
            $turns = array_filter(is_array($turns) ? $turns : [], fn ($at) => is_numeric($at) && $at > $now - 1000 && $at < $now + 600_000);

            // Asking again while waiting keeps the same place: pressing Buy many times gains nothing.
            if (($turns[$memberId] ?? 0) <= $now) {
                // Full seconds hold 15 turns each: the new turn is one second after the 15th last one.
                unset($turns[$memberId]);
                $last = array_values($turns);
                sort($last);
                $at = max($now, $last ? end($last) : 0);
                if (count($last) >= self::PER_SECOND) {
                    $at = max($at, $last[count($last) - self::PER_SECOND] + 1000);
                }
                // A member whose earlier turn has just passed still counts in that second.
                $turns[$memberId] = $at;
                ftruncate($file, 0);
                rewind($file);
                fwrite($file, json_encode($turns));
                fflush($file);
            }
            $mine = $turns[$memberId];

            return [
                'wait_ms' => (int) max(0, $mine - $now),
                'number' => 1 + count(array_filter($turns, fn ($at, $id) => $at > $now && $at < $mine && (string) $id !== $memberId, ARRAY_FILTER_USE_BOTH)),
            ];
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }
}
