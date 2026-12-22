<?php

use App\Models\LevelIncome;
use App\Models\NftPurchase;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserUplineLevel;
use App\Services\LevelIncomeService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Level income used to be skipped for uplines who did not yet have enough active directs at the
 * moment of a purchase. Every upline now earns it (the Level Open Target is applied at payout),
 * so this creates the missing income for purchases made before the change.
 * Safe to run again: it only adds rows that do not exist yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rollover = Setting::getBool('enable_level_income_rollover', true);

        DB::transaction(function () use ($rollover) {
            $purchases = NftPurchase::query()->orderBy('purchased_at')->orderBy('id')->get();

            foreach ($purchases as $purchase) {
                $uplines = UserUplineLevel::query()
                    ->where('member_user_id', $purchase->user_id)
                    ->whereBetween('level', [1, 21])
                    ->orderBy('level')
                    ->get();

                foreach ($uplines as $upline) {
                    $exists = LevelIncome::query()
                        ->where('nft_purchase_id', $purchase->id)
                        ->where('beneficiary_user_id', $upline->ancestor_user_id)
                        ->exists();
                    if ($exists) {
                        continue;
                    }

                    $ancestor = User::query()->where('user_id', $upline->ancestor_user_id)->lockForUpdate()->first();
                    if (! $ancestor || $ancestor->status === 'Suspended') {
                        continue;
                    }

                    $level = (int) $upline->level;
                    $rate = LevelIncomeService::LEVEL_RATES[$level] ?? 0.1;
                    $orderTotal = (float) $purchase->total_amount > 0
                        ? (float) $purchase->total_amount
                        : (float) $purchase->unit_price * max(1, (int) $purchase->quantity);
                    $amount = round($orderTotal * ($rate / 100), 2);
                    if ($amount <= 0) {
                        continue;
                    }

                    $purchaseDate = $purchase->ist_purchase_date->toDateString();

                    // Same rule as at purchase time: bound to the upline's own active NFT of that day...
                    $bound = NftPurchase::query()
                        ->where('user_id', $ancestor->user_id)
                        ->whereDate('ist_purchase_date', $purchaseDate)
                        ->where('status', 'Active')
                        ->orderBy('slot_number')
                        ->first();
                    // ...or, as rolled-over income, to the first active NFT the upline bought after it.
                    if (! $bound) {
                        if (! $rollover) {
                            continue;
                        }
                        $bound = NftPurchase::query()
                            ->where('user_id', $ancestor->user_id)
                            ->where('status', 'Active')
                            ->where('purchased_at', '>=', $purchase->purchased_at)
                            ->orderBy('purchased_at')
                            ->first();
                    }

                    LevelIncome::query()->create([
                        'beneficiary_user_id' => $ancestor->user_id,
                        'beneficiary_name' => $ancestor->user_name,
                        'buyer_user_id' => $purchase->user_id,
                        'buyer_name' => $purchase->user_name,
                        'nft_purchase_id' => $purchase->id,
                        'slot_number' => $purchase->slot_number,
                        'slot_code' => $purchase->slot_code,
                        'nft_count' => max(1, (int) $purchase->quantity),
                        'level' => $level,
                        'rate_percent' => $rate,
                        'amount' => $amount,
                        'status' => $bound ? 'Pending' : 'Locked',
                        'bound_maturity_slot' => $bound?->maturity_slot_number,
                        'bound_purchase_id' => $bound?->id,
                        'ist_achievement_date' => $purchaseDate,
                        'achievement_at' => $purchase->purchased_at,
                    ]);

                    $ancestor->level_income_total = round((float) $ancestor->level_income_total + $amount, 2);
                    $ancestor->save();
                }
            }
        });
    }

    public function down(): void
    {
        // Income rows are kept: they may already be bound to maturities or paid out.
    }
};
