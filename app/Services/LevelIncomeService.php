<?php

namespace App\Services;

use App\Models\LevelIncome;
use App\Models\NftPurchase;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserUplineLevel;
use Illuminate\Support\Collection;

class LevelIncomeService
{
    public const LEVEL_RATES = [
        1 => 2.0,
        2 => 1.0,
        3 => 0.5,
        4 => 0.4,
        5 => 0.3,
        6 => 0.2,
        7 => 0.2,
        8 => 0.1, 9 => 0.1, 10 => 0.1, 11 => 0.1, 12 => 0.1,
        13 => 0.1, 14 => 0.1, 15 => 0.1, 16 => 0.1, 17 => 0.1,
        18 => 0.1, 19 => 0.1, 20 => 0.1, 21 => 0.1,
    ];

    public static function requiredDirectsForLevel(int $level): int
    {
        if ($level === 1) {
            return 1;
        }
        if ($level <= 3) {
            return 2;
        }
        if ($level <= 7) {
            return 3;
        }

        return 4; // Levels 8 to 21 require 4 active directs (Rewards require 5)
    }

    /**
     * "Level Open Target" (plan p.8): 1 active direct opens L1, 2 open L2-3, 3 open L4-7, 4 open L8-21.
     * The root admin is exempt, and the admin setting can switch the rule off.
     * Checked when income is PAID (at maturity), never when it is earned, so timing does not matter.
     */
    public static function isLevelOpenFor(User $user, int $level): bool
    {
        if ($user->role === 'admin' || ! Setting::getBool('require_directs_for_levels', true)) {
            return true;
        }

        return User::query()->where('sponsor_id', $user->user_id)->where('status', 'Active')->count()
            >= self::requiredDirectsForLevel($level);
    }

    /**
     * Distributes Level Income across up to 21 upline levels for an NFT purchase order.
     * Every upline gets the calculated amount, whatever their active directs are right now;
     * the Level Open Target is applied when the income is paid out at maturity.
     */
    public function distributeForPurchase(NftPurchase $purchase, int $nftQtyInOrder, float $orderTotalAmount): Collection
    {
        $enableRollover = Setting::getBool('enable_level_income_rollover', true);

        $uplines = UserUplineLevel::query()
            ->where('member_user_id', $purchase->user_id)
            ->whereBetween('level', [1, 21])
            ->orderBy('level')
            ->get();

        $created = collect();

        foreach ($uplines as $upline) {
            $ancestor = User::query()->where('user_id', $upline->ancestor_user_id)->lockForUpdate()->first();
            if (! $ancestor || $ancestor->status === 'Suspended') {
                continue;
            }

            $rate = self::LEVEL_RATES[$upline->level] ?? 0.1;
            $amount = round($orderTotalAmount * ($rate / 100), 2);
            if ($amount <= 0) {
                continue;
            }

            // Check if beneficiary bought at least 1 Active NFT on the same IST date. Two slots can sell on
            // one date, so their NFT in the buyer's own slot comes first (Slot 9 income matures with Slot 9's NFT).
            $sameDayPurchase = NftPurchase::query()
                ->where('user_id', $ancestor->user_id)
                ->where('ist_purchase_date', $purchase->ist_purchase_date)
                ->where('status', 'Active')
                ->orderByRaw('CASE WHEN slot_number = ? THEN 0 ELSE 1 END', [$purchase->slot_number])
                ->orderBy('slot_number')
                ->orderBy('id')
                ->first();

            if (! $sameDayPurchase && ! $enableRollover) {
                continue;
            }

            $status = $sameDayPurchase ? 'Pending' : 'Locked';
            $boundMaturitySlot = $sameDayPurchase?->maturity_slot_number;
            $boundPurchaseId = $sameDayPurchase?->id;

            $income = LevelIncome::query()->create([
                'beneficiary_user_id' => $ancestor->user_id,
                'beneficiary_name' => $ancestor->user_name,
                'buyer_user_id' => $purchase->user_id,
                'buyer_name' => $purchase->user_name,
                'nft_purchase_id' => $purchase->id,
                'slot_number' => $purchase->slot_number,
                'slot_code' => $purchase->slot_code,
                'nft_count' => $nftQtyInOrder,
                'level' => $upline->level,
                'rate_percent' => $rate,
                'amount' => $amount,
                'status' => $status,
                'bound_maturity_slot' => $boundMaturitySlot,
                'bound_purchase_id' => $boundPurchaseId,
                'ist_achievement_date' => $purchase->ist_purchase_date,
                'achievement_at' => $purchase->purchased_at,
            ]);

            $ancestor->level_income_total = round((float) $ancestor->level_income_total + $amount, 2);
            $ancestor->save();

            $created->push($income);
        }

        return $created;
    }

    /**
     * When a user purchases an NFT, any Locked level income (earned on earlier days when they didn't buy)
     * AND any same-day Pending unbound income attaches to this purchase's Maturity Slot (DigiGrow-1.pdf p.13).
     */
    public function bindPendingOrLockedToPurchase(NftPurchase $purchase): int
    {
        $affected = LevelIncome::query()
            ->where('beneficiary_user_id', $purchase->user_id)
            ->where(function ($q) use ($purchase) {
                $q->where('status', 'Locked')
                    ->orWhere(function ($q2) use ($purchase) {
                        $q2->where('status', 'Pending')
                            ->whereNull('bound_maturity_slot')
                            ->where('ist_achievement_date', $purchase->ist_purchase_date);
                    })
                    // Same-day income from this very slot that was holding on to an NFT of another slot.
                    ->orWhere(function ($q3) use ($purchase) {
                        $q3->where('status', 'Pending')
                            ->where('slot_number', $purchase->slot_number)
                            ->where('bound_maturity_slot', '!=', $purchase->maturity_slot_number)
                            ->where('ist_achievement_date', $purchase->ist_purchase_date);
                    });
            })
            ->update([
                'status' => 'Pending',
                'bound_maturity_slot' => $purchase->maturity_slot_number,
                'bound_purchase_id' => $purchase->id,
            ]);

        return $affected;
    }
}
