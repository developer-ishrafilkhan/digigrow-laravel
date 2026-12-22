<?php

namespace App\Console\Commands;

use App\Services\SlotMaturityService;
use Illuminate\Console\Command;

class OpenDailyNftSlotCommand extends Command
{
    protected $signature = 'nft:open-daily-slot';

    protected $description = 'Automatically open the next NFT slot at 09:00 AM IST when prior slots are sold out';

    public function handle(SlotMaturityService $slotMaturityService): int
    {
        $slot = $slotMaturityService->ensureDailySlotOpened();

        if ($slot) {
            $this->info("Opened NFT Slot {$slot->slot_code} ({$slot->total_nfts} NFTs).");
        } else {
            $this->line('No new daily NFT slot opened.');
        }

        return self::SUCCESS;
    }
}
