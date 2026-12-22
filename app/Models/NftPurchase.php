<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NftPurchase extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'slot_number',
        'slot_code',
        'nft_index',
        'quantity',
        'unit_price',
        'total_amount',
        'self_bonus_amount',
        'maturity_slot_number',
        'status',
        'ist_purchase_date',
        'purchased_at',
        'matured_at',
    ];

    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
            'nft_index' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'self_bonus_amount' => 'decimal:2',
            'maturity_slot_number' => 'integer',
            'ist_purchase_date' => 'date',
            'purchased_at' => 'datetime',
            'matured_at' => 'datetime',
        ];
    }

    /** Number of the last NFT in this purchase (a purchase of N NFTs holds nft_index … nft_index + N - 1). */
    public function getLastNftIndexAttribute(): int
    {
        return (int) $this->nft_index + max(1, (int) $this->quantity) - 1;
    }

    /** "#4" for one NFT, "#4–#5" for a purchase of several. */
    public function getNftRangeAttribute(): string
    {
        return $this->last_nft_index > (int) $this->nft_index
            ? '#'.$this->nft_index.'–#'.$this->last_nft_index
            : '#'.$this->nft_index;
    }
}
