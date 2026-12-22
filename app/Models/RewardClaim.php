<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardClaim extends Model
{
    protected $fillable = [
        'user_id',
        'reward_milestone_id',
        'direct_business_at_claim',
        'reward_amount',
        'status',
        'maturity_payout_id',
        'earned_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'direct_business_at_claim' => 'decimal:2',
            'reward_amount' => 'decimal:2',
            'earned_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function milestone()
    {
        return $this->belongsTo(RewardMilestone::class, 'reward_milestone_id');
    }
}
