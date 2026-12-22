<?php

namespace App\Support;

use App\Models\NftSlot;
use Throwable;

/**
 * What the Buy NFT card shows right now: every open slot or, when all are sold out, the latest slot at 0.
 *
 * It is also written to public/slot-status.json after every slot change. Open pages read that plain file
 * each second around 09:00 AM, which costs no PHP process and no database connection.
 */
class SlotStatus
{
    /** @return array<int, array{slot:int, code:string, total:int, available:int, open:bool}> */
    public static function display(): array
    {
        $slots = NftSlot::query()->where('status', 'Open')->orderBy('slot_number')->get();
        if ($slots->isEmpty()) {
            $slots = NftSlot::query()->orderByDesc('slot_number')->limit(1)->get();
        }

        return $slots->map(fn (NftSlot $s) => [
            'slot' => (int) $s->slot_number,
            'code' => (string) $s->slot_code,
            'total' => (int) $s->total_nfts,
            'available' => (int) $s->available_nfts,
            'open' => $s->status === 'Open',
        ])->values()->all();
    }

    public static function path(): string
    {
        return app()->runningUnitTests()
            ? storage_path('framework/testing/slot-status.json')
            : public_path('slot-status.json');
    }

    /** Never throws: a purchase that has already been saved must not fail because of this file. */
    public static function publish(): void
    {
        $lock = null;
        try {
            // Read and write under one lock, so the last writer always has the latest numbers.
            $lock = fopen(storage_path('framework/slot-status.lock'), 'c');
            if ($lock) {
                flock($lock, LOCK_EX);
            }
            $path = self::path();
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            $tmp = $path.'.'.getmypid().'.tmp';
            if (file_put_contents($tmp, json_encode(['display' => self::display()])) !== false) {
                chmod($tmp, 0644);
                rename($tmp, $path);
            }
        } catch (Throwable $e) {
            report($e);
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }
}
