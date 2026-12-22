<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaturityPayout extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'origin_slot_number',
        'maturity_slot_number',
        'nft_count',
        'principal_amount',
        'self_bonus_amount',
        'level_income_released',
        'rewards_released',
        'total_credited',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'origin_slot_number' => 'integer',
            'maturity_slot_number' => 'integer',
            'nft_count' => 'integer',
            'principal_amount' => 'decimal:2',
            'self_bonus_amount' => 'decimal:2',
            'level_income_released' => 'decimal:2',
            'rewards_released' => 'decimal:2',
            'total_credited' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function allocations()
    {
        return $this->hasMany(MaturityAllocation::class);
    }
}
