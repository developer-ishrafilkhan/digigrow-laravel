<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaturityAllocation extends Model
{
    protected $fillable = [
        'maturity_payout_id',
        'receiver_user_id',
        'receiver_name',
        'contributor_user_id',
        'contributor_name',
        'origin_slot_number',
        'maturity_slot_number',
        'amount',
        'status',
        'allocated_at',
    ];

    protected function casts(): array
    {
        return [
            'origin_slot_number' => 'integer',
            'maturity_slot_number' => 'integer',
            'amount' => 'decimal:2',
            'allocated_at' => 'datetime',
        ];
    }
}
