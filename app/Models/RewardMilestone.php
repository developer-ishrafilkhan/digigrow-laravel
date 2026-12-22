<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardMilestone extends Model
{
    protected $fillable = [
        'sort_order',
        'label',
        'target_business',
        'reward_amount',
        'required_active_directs',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'target_business' => 'decimal:2',
            'reward_amount' => 'decimal:2',
            'required_active_directs' => 'integer',
        ];
    }
}
