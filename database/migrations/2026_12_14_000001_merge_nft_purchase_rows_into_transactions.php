<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * NFTs bought together used to be saved as one row per NFT (quantity 1 each).
 * New purchases are saved as one row per transaction (quantity N). This merges the
 * old per-NFT rows of each transaction into one row: same buyer, slot, purchase time,
 * status and price, with consecutive NFT numbers. The first row (the one level
 * income already points to) is kept; any reference to a merged row moves to it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $rows = DB::table('nft_purchases')
                ->orderBy('user_id')->orderBy('slot_number')->orderBy('purchased_at')->orderBy('nft_index')->orderBy('id')
                ->get();

            $groups = [];
            $current = null;
            foreach ($rows as $row) {
                $sameTx = $current
                    && $current['head']->user_id === $row->user_id
                    && (int) $current['head']->slot_number === (int) $row->slot_number
                    && (string) $current['head']->purchased_at === (string) $row->purchased_at
                    && $current['head']->status === $row->status
                    && (string) $current['head']->unit_price === (string) $row->unit_price
                    && (int) $row->nft_index === $current['next_index'];

                if ($sameTx) {
                    $current['rows'][] = $row;
                    $current['next_index'] = (int) $row->nft_index + max(1, (int) $row->quantity);
                } else {
                    if ($current) {
                        $groups[] = $current;
                    }
                    $current = ['head' => $row, 'rows' => [$row], 'next_index' => (int) $row->nft_index + max(1, (int) $row->quantity)];
                }
            }
            if ($current) {
                $groups[] = $current;
            }

            foreach ($groups as $g) {
                if (count($g['rows']) < 2) {
                    continue;
                }
                $keep = collect($g['rows'])->sortBy('id')->first();
                $others = collect($g['rows'])->pluck('id')->reject(fn ($id) => $id === $keep->id)->values()->all();

                DB::table('nft_purchases')->where('id', $keep->id)->update([
                    'nft_index' => (int) $g['head']->nft_index,
                    'quantity' => collect($g['rows'])->sum(fn ($r) => max(1, (int) $r->quantity)),
                    'total_amount' => round(collect($g['rows'])->sum(fn ($r) => (float) $r->total_amount), 2),
                    'self_bonus_amount' => round(collect($g['rows'])->sum(fn ($r) => (float) $r->self_bonus_amount), 2),
                ]);
                DB::table('level_incomes')->whereIn('nft_purchase_id', $others)->update(['nft_purchase_id' => $keep->id]);
                DB::table('level_incomes')->whereIn('bound_purchase_id', $others)->update(['bound_purchase_id' => $keep->id]);
                DB::table('nft_purchases')->whereIn('id', $others)->delete();
            }
        });
    }

    public function down(): void
    {
        // Merged rows are not split back: totals, quantities and NFT numbers are all preserved in the kept row.
    }
};
