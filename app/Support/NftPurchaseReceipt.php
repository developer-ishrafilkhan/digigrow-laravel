<?php

namespace App\Support;

use App\Models\User;

/** Builds the details shown in the "NFT purchased" popup from NftPurchaseService::buy()'s result. */
class NftPurchaseReceipt
{
    public static function make(array $result, int $quantity, string $userId, string $historyRoute): array
    {
        $purchases = collect($result['purchases'] ?? []);
        $first = $purchases->min('nft_index');
        $last = $purchases->max(fn ($p) => $p->last_nft_index);
        $maturitySlot = $purchases->first()?->maturity_slot_number;
        $total = (float) $result['total_cost'];

        return [
            'slot_code' => $result['slot']->slot_code,
            'quantity' => $quantity,
            'nft_numbers' => $first === null ? null : ($last > $first ? '#'.$first.'–#'.$last : '#'.$first),
            'amount' => $total,
            'expected_return' => round($total * 1.1, 2),
            'maturity_slot' => $maturitySlot ? str_pad((string) $maturitySlot, 7, '0', STR_PAD_LEFT) : null,
            'balance' => (float) User::query()->where('user_id', $userId)->value('ewallet_balance'),
            'payouts' => count($result['payouts'] ?? []),
            'history_url' => route($historyRoute),
        ];
    }
}
