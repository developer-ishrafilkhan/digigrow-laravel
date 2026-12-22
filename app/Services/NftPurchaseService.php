<?php

namespace App\Services;

use App\Models\NftPurchase;
use App\Models\NftSlot;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserUplineLevel;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class NftPurchaseService
{
    public function __construct(
        private readonly BookingWindowService $bookingWindowService,
        private readonly WalletService $walletService,
        private readonly LevelIncomeService $levelIncomeService,
        private readonly RewardService $rewardService,
        private readonly SlotMaturityService $slotMaturityService,
    ) {
    }

    /**
     * Returns total NFTs purchased by $userId in the current IST booking day (09:00 AM to 09:00 AM).
     */
    public function countPurchasedInWindow(string $userId, ?CarbonInterface $now = null): int
    {
        $timestamp = $now
            ? Carbon::instance($now)->setTimezone(BookingWindowService::TZ)
            : Carbon::now(BookingWindowService::TZ);

        $window = $this->bookingWindowService->status($timestamp);
        $openUtc = $window['open_at']->copy()->timezone(config('app.timezone', 'UTC'));
        $closeUtc = $window['close_at']->copy()->timezone(config('app.timezone', 'UTC'));

        return (int) NftPurchase::query()
            ->where('user_id', $userId)
            ->whereBetween('purchased_at', [$openUtc, $closeUtc])
            ->sum('quantity');
    }

    /**
     * Purchases $quantity NFTs in $slotNumber atomically inside a DB transaction.
     */
    public function buy(
        string $buyerUserId,
        int $slotNumber,
        int $quantity,
        ?CarbonInterface $now = null,
        bool $bypassWindow = false,
        bool $enforceDailyLimitForAdmin = false // unused: there is no daily cap any more, kept for existing callers
    ): array {
        $timestamp = $now
            ? Carbon::instance($now)->setTimezone(BookingWindowService::TZ)
            : Carbon::now(BookingWindowService::TZ);

        if (! $bypassWindow) {
            $window = $this->bookingWindowService->status($timestamp);
            if (! $window['is_open']) {
                throw new DomainException('NFT booking window is closed. Purchases reopen daily at 09:00 AM IST.');
            }
        }

        $minBuy = (int) Setting::getValue('min_nft_per_buy', 1);
        $maxBuy = (int) Setting::getValue('max_nft_per_buy', 5);
        $unitPrice = (float) Setting::getValue('nft_price', 1000);
        $bonusRate = (float) Setting::getValue('self_bonus_percent', 10);

        if ($quantity < $minBuy || $quantity > $maxBuy) {
            throw new DomainException($minBuy === $maxBuy
                ? "You can buy {$maxBuy} NFT".($maxBuy > 1 ? 's' : '').' per purchase. You can buy again anytime.'
                : "You can buy {$minBuy} to {$maxBuy} NFTs per purchase. You can buy again anytime.");
        }

        // Lock order: the slot first, then members. Buyers of one slot then queue at the slot while holding no
        // member lock, so a buyer paying level income to an upline who is buying at the same moment cannot
        // deadlock with that upline. A deadlock from anything else is retried (up to 3 attempts): the whole
        // purchase rolls back each time, so the wallet is never debited twice.
        return DB::transaction(function () use ($buyerUserId, $slotNumber, $quantity, $unitPrice, $bonusRate, $timestamp) {
            $slot = NftSlot::query()->where('slot_number', $slotNumber)->lockForUpdate()->firstOrFail();

            $buyer = User::query()->where('user_id', $buyerUserId)->lockForUpdate()->firstOrFail();
            if ($buyer->status === 'Suspended') {
                throw new DomainException('Suspended accounts cannot purchase NFTs.');
            }

            // No daily cap: a member may buy again any number of times.
            // Each purchase is limited to min_nft_per_buy..max_nft_per_buy (checked above).

            if ($slot->status !== 'Open' || $slot->available_nfts < $quantity) {
                throw new DomainException("Slot {$slot->slot_code} only has {$slot->available_nfts} NFT(s) available.");
            }

            $totalCost = round($unitPrice * $quantity, 2);
            $unitSelfBonus = round($unitPrice * ($bonusRate / 100), 2);
            $istDate = $timestamp->toDateString();

            // 1. Atomic E-Wallet Debit
            $this->walletService->debit(
                $buyer->user_id,
                $totalCost,
                'NFT Purchase',
                "Bought {$quantity} NFT(s) in Slot {$slot->slot_code}",
                null,
                null,
                'Recorded',
                $timestamp
            );

            // 2. One record per purchase: buying N NFTs together is one transaction holding
            //    NFT numbers nft_index … nft_index + N - 1 of the slot.
            $startIndex = $slot->sold_nfts + 1;
            $maturitySlot = $slot->slot_number + 3;

            $purchase = NftPurchase::query()->create([
                'user_id' => $buyer->user_id,
                'user_name' => $buyer->user_name,
                'slot_number' => $slot->slot_number,
                'slot_code' => $slot->slot_code,
                'nft_index' => $startIndex,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_amount' => $totalCost,
                'self_bonus_amount' => round($unitSelfBonus * $quantity, 2),
                'maturity_slot_number' => $maturitySlot,
                'status' => 'Active',
                'ist_purchase_date' => $istDate,
                'purchased_at' => $timestamp,
            ]);
            $createdPurchases = collect([$purchase]);

            // 3. Update slot inventory
            $slot->sold_nfts += $quantity;
            if ($slot->sold_nfts >= $slot->total_nfts) {
                $slot->status = 'Sold Out';
                $slot->sold_out_at = $timestamp;
            }
            $slot->save();

            // 4. Activate buyer if still Pending & propagate to UserUplineLevel
            if ($buyer->status !== 'Active') {
                $buyer->status = 'Active';
                $buyer->activation_date = $buyer->activation_date ?? $istDate;
                $buyer->save();

                UserUplineLevel::query()
                    ->where('member_user_id', $buyer->user_id)
                    ->update(['status' => 'Active']);
            }

            $firstPurchase = $createdPurchases->first();

            // 5. Bind any previously Locked/rolled-over Level Income or same-day pending income to this purchase's Maturity Slot
            $this->levelIncomeService->bindPendingOrLockedToPurchase($firstPurchase);

            // 6. Distribute Level Income up 21 levels for this purchase order
            $this->levelIncomeService->distributeForPurchase($firstPurchase, $quantity, $totalCost);

            // 7. Re-evaluate direct sponsor's Milestone Rewards (5 active directs + L1 volume)
            $this->rewardService->evaluateSponsor($buyer->sponsor_id, $timestamp);

            // 8. If slot sold out, trigger Slot (S - 3) maturity payouts + auto-release if enabled
            $payouts = [];
            if ($slot->status === 'Sold Out') {
                $payouts = $this->slotMaturityService->processSlotSellout($slot->slot_number, $timestamp);
            }

            return [
                'purchases' => $createdPurchases,
                'slot' => $slot->fresh(),
                'payouts' => $payouts,
                'total_cost' => $totalCost,
            ];
        }, 3);
    }
}
