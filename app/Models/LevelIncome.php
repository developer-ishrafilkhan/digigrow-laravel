<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LevelIncome extends Model
{
    protected $fillable = [
        'beneficiary_user_id',
        'beneficiary_name',
        'buyer_user_id',
        'buyer_name',
        'nft_purchase_id',
        'slot_number',
        'slot_code',
        'nft_count',
        'level',
        'rate_percent',
        'amount',
        'status',
        'bound_maturity_slot',
        'bound_purchase_id',
        'ist_achievement_date',
        'achievement_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
            'nft_count' => 'integer',
            'level' => 'integer',
            'rate_percent' => 'decimal:2',
            'amount' => 'decimal:2',
            'bound_maturity_slot' => 'integer',
            'ist_achievement_date' => 'date',
            'achievement_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }
}
