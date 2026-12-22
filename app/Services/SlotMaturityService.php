<?php

namespace App\Services;

use App\Models\LevelIncome;
use App\Models\MaturityAllocation;
use App\Models\MaturityPayout;
use App\Models\NftPurchase;
use App\Models\NftRelease;
use App\Models\NftSchedule;
use App\Models\NftSlot;
use App\Models\RewardClaim;
use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SlotMaturityService
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly BookingWindowService $bookingWindowService,
    ) {
    }

    /**
     * Returns scheduled capacity for a slot number (increases every 3 slots / 3 days).
     */
    public function scheduledCapacityForSlot(int $slotNumber): int
    {
        $schedule = NftSchedule::query()->find($slotNumber);
        if ($schedule) {
            return (int) $schedule->nfts_per_slot;
        }

        return $this->fallbackCapacityForSlot($slotNumber);
    }

    /**
     * Opens the next NFT slot at/after 09:00 AM IST, only when no slot is open and the latest
     * slot sold out before today's 09:00 AM. A slot that sells out during the day is replaced at
     * the next 09:00 AM; a slot that has not sold out simply stays open.
     */
    public function ensureDailySlotOpened(?CarbonInterface $now = null): ?NftSlot
    {
        if (! Setting::getBool('auto_release_next_slot', true)) {
            return null;
        }

        $timestamp = $now
            ? Carbon::instance($now)->setTimezone(BookingWindowService::TZ)
            : Carbon::now(BookingWindowService::TZ);

        $window = $this->bookingWindowService->status($timestamp);
        if (! $window['is_open']) {
            return null;
        }

        $openAtIst = $window['open_at'];
        $openAtDb = $openAtIst->copy()->timezone(config('app.timezone', 'UTC'));

        return DB::transaction(function () use ($openAtIst, $openAtDb) {
            $latestSlot = NftSlot::query()->orderByDesc('slot_number')->lockForUpdate()->first();
            if (! $latestSlot) {
                return null;
            }

            if (NftSlot::query()->where('status', 'Open')->lockForUpdate()->exists()) {
                return null;
            }

            // Sold out (or, failing that, released) during the current booking day: wait for the next 09:00 AM.
            $finishedAt = $latestSlot->sold_out_at ?? $latestSlot->released_at;
            if ($finishedAt && $finishedAt->copy()->timezone(config('app.timezone', 'UTC'))->gte($openAtDb)) {
                return null;
            }
            if ($latestSlot->released_at && $latestSlot->released_at->copy()->timezone(config('app.timezone', 'UTC'))->gte($openAtDb)) {
                return null;
            }

            $created = $this->releaseSlots(1, 'auto', 'DGW2026000001', $openAtIst);

            return $created->first();
        });
    }

    /**
     * Release N new NFT slots starting after the highest existing slot_number.
     */
    public function releaseSlots(int $count, string $mode, string $adminUserId, ?CarbonInterface $now = null): Collection
    {
        if ($count < 1 || $count > 20) {
            throw new DomainException('Slots to release must be between 1 and 20.');
        }

        return DB::transaction(function () use ($count, $mode, $adminUserId, $now) {
            $lastSlot = (int) (NftSlot::query()->max('slot_number') ?? 0);
            $timestamp = $now ?? Carbon::now('Asia/Kolkata');
            $created = collect();

            for ($i = 1; $i <= $count; $i++) {
                $slotNum = $lastSlot + $i;
                $capacity = $this->scheduledCapacityForSlot($slotNum);

                $slot = NftSlot::query()->create([
                    'slot_number' => $slotNum,
                    'slot_code' => str_pad((string) $slotNum, 7, '0', STR_PAD_LEFT),
                    'total_nfts' => $capacity,
                    'sold_nfts' => 0,
                    'status' => 'Open',
                    'release_mode' => $mode === 'auto' ? 'auto' : 'manual',
                    'released_by' => $adminUserId,
                    'released_at' => $timestamp,
                ]);
                $created->push($slot);
            }

            $firstCode = $created->first()->slot_code;
            $lastCode = $created->last()->slot_code;

            NftRelease::query()->create([
                'mode' => $mode === 'auto' ? 'auto' : 'manual',
                'slots_created' => $count,
                'slot_range' => $count === 1 ? $firstCode : "{$firstCode} - {$lastCode}",
                'admin_id' => $adminUserId,
                'released_at' => $timestamp,
            ]);

            return $created;
        });
    }

    /**
     * Triggered when Slot S finishes selling out: settles all Active NFTs in Slot (S - 3).
     */
    public function processSlotSellout(int $soldOutSlotNumber, ?CarbonInterface $now = null): array
    {
        $timestamp = $now ?? Carbon::now('Asia/Kolkata');
        $maturedSlotNumber = $soldOutSlotNumber - 3;
        $payoutsCreated = [];

        if ($maturedSlotNumber >= 1) {
            $activePurchases = NftPurchase::query()
                ->where('slot_number', $maturedSlotNumber)
                ->where('status', 'Active')
                ->lockForUpdate()
                ->get();

            $contributors = NftPurchase::query()
                ->where('slot_number', $soldOutSlotNumber)
                ->orderBy('nft_index')
                ->get();

            $byOwner = $activePurchases->groupBy('user_id');

            foreach ($byOwner as $ownerUserId => $ownerPurchases) {
                $qty = (int) $ownerPurchases->sum(fn ($p) => max(1, (int) $p->quantity));
                $principal = round((float) $ownerPurchases->sum('total_amount'), 2);
                $selfBonus = round((float) $ownerPurchases->sum('self_bonus_amount'), 2);
                $ownerName = $ownerPurchases->first()->user_name;

                // Release all Pending Level Incomes bound to this maturity slot (S + 3)
                $boundIncomes = LevelIncome::query()
                    ->where('beneficiary_user_id', $ownerUserId)
                    ->where('status', 'Pending')
                    ->where('bound_maturity_slot', $soldOutSlotNumber)
                    ->lockForUpdate()
                    ->get();

                // Only levels the owner has opened (active directs, plan p.8) are paid now. The rest stay
                // visible and wait (Locked) for the owner's next NFT maturity, by which time they may qualify.
                $owner = \App\Models\User::query()->where('user_id', $ownerUserId)->first();
                [$pendingIncomes, $notOpenYet] = $boundIncomes->partition(
                    fn ($income) => $owner && LevelIncomeService::isLevelOpenFor($owner, (int) $income->level)
                );
                if ($notOpenYet->isNotEmpty()) {
                    LevelIncome::query()->whereIn('id', $notOpenYet->pluck('id'))->update([
                        'status' => 'Locked',
                        'bound_maturity_slot' => null,
                        'bound_purchase_id' => null,
                    ]);
                }
                $levelReleased = round((float) $pendingIncomes->sum('amount'), 2);

                // Release any Held milestone rewards waiting for an NFT maturity payout
                $heldRewards = RewardClaim::query()
                    ->where('user_id', $ownerUserId)
                    ->where('status', 'Held')
                    ->lockForUpdate()
                    ->get();
                $rewardsReleased = round((float) $heldRewards->sum('reward_amount'), 2);

                $totalCredit = round($principal + $selfBonus + $levelReleased + $rewardsReleased, 2);

                $payout = MaturityPayout::query()->create([
                    'user_id' => $ownerUserId,
                    'user_name' => $ownerName,
                    'origin_slot_number' => $maturedSlotNumber,
                    'maturity_slot_number' => $soldOutSlotNumber,
                    'nft_count' => $qty,
                    'principal_amount' => $principal,
                    'self_bonus_amount' => $selfBonus,
                    'level_income_released' => $levelReleased,
                    'rewards_released' => $rewardsReleased,
                    'total_credited' => $totalCredit,
                    'status' => 'Paid',
                    'paid_at' => $timestamp,
                ]);

                // Record contributor shares across Slot S buyers for Pay & Receive transparency ledgers
                if ($contributors->isNotEmpty()) {
                    // Each contributor row is one purchase that may hold several NFTs: share by NFT count.
                    $baseAmount = round($principal + $selfBonus, 2);
                    $totalUnits = max(1, (int) $contributors->sum(fn ($c) => max(1, (int) $c->quantity)));
                    $sharePerUnit = round($baseAmount / $totalUnits, 2);
                    $remaining = $baseAmount;
                    $totalContrib = $contributors->count();

                    foreach ($contributors->values() as $idx => $contrib) {
                        $share = ($idx === $totalContrib - 1)
                            ? round($remaining, 2)
                            : round($sharePerUnit * max(1, (int) $contrib->quantity), 2);
                        $remaining = round($remaining - $share, 2);

                        MaturityAllocation::query()->create([
                            'maturity_payout_id' => $payout->id,
                            'receiver_user_id' => $ownerUserId,
                            'receiver_name' => $ownerName,
                            'contributor_user_id' => $contrib->user_id,
                            'contributor_name' => $contrib->user_name,
                            'origin_slot_number' => $maturedSlotNumber,
                            'maturity_slot_number' => $soldOutSlotNumber,
                            'amount' => $share,
                            'status' => 'Completed',
                            'allocated_at' => $timestamp,
                        ]);
                    }
                }

                // Mark purchases Matured
                NftPurchase::query()
                    ->whereIn('id', $ownerPurchases->pluck('id'))
                    ->update([
                        'status' => 'Matured',
                        'matured_at' => $timestamp,
                    ]);

                // Mark bound Level Incomes Paid
                if ($pendingIncomes->isNotEmpty()) {
                    LevelIncome::query()
                        ->whereIn('id', $pendingIncomes->pluck('id'))
                        ->update([
                            'status' => 'Paid',
                            'paid_at' => $timestamp,
                        ]);
                }

                // Mark Held Rewards Paid
                if ($heldRewards->isNotEmpty()) {
                    RewardClaim::query()
                        ->whereIn('id', $heldRewards->pluck('id'))
                        ->update([
                            'status' => 'Paid',
                            'maturity_payout_id' => $payout->id,
                            'paid_at' => $timestamp,
                        ]);
                }

                // Credit E-Wallet with itemized ledger notes
                $originCode = str_pad((string) $maturedSlotNumber, 7, '0', STR_PAD_LEFT);
                $matCode = str_pad((string) $soldOutSlotNumber, 7, '0', STR_PAD_LEFT);

                $this->walletService->credit(
                    $ownerUserId,
                    $principal + $selfBonus,
                    'Maturity Payout (110%)',
                    "Slot {$originCode} matured at Slot {$matCode} ({$qty} NFT: ₹".number_format($principal, 0)." + ₹".number_format($selfBonus, 0)." Self Bonus)",
                    null,
                    null,
                    'Recorded',
                    $timestamp
                );

                if ($levelReleased > 0) {
                    $this->walletService->credit(
                        $ownerUserId,
                        $levelReleased,
                        'Level Income Release',
                        "Level income released with Slot {$originCode} maturity at {$matCode}",
                        null,
                        null,
                        'Recorded',
                        $timestamp
                    );
                }

                if ($rewardsReleased > 0) {
                    $this->walletService->credit(
                        $ownerUserId,
                        $rewardsReleased,
                        'Reward Milestone Release',
                        "Direct team reward released with Slot {$originCode} maturity at {$matCode}",
                        null,
                        null,
                        'Recorded',
                        $timestamp
                    );
                }

                $payoutsCreated[] = $payout;
            }
        }

        // Next slot opens automatically only at 09:00 AM IST via ensureDailySlotOpened() / daily scheduler.
        return $payoutsCreated;
    }

    private function fallbackCapacityForSlot(int $slotNumber): int
    {
        $max = NftSchedule::query()->orderByDesc('slot_number')->first();
        if (! $max) {
            $steps = intdiv(max(0, $slotNumber - 1), 3);
            $cap = 10;
            for ($i = 0; $i < $steps; $i++) {
                $cap = (int) ceil($cap * 1.2);
            }

            return $cap;
        }
        $stepsAbove = intdiv(max(1, $slotNumber - $max->slot_number + 2), 3);

        return (int) round($max->nfts_per_slot * (1.2 ** max(1, $stepsAbove)));
    }
}
