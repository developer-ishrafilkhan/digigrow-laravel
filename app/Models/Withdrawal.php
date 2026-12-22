<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $fillable = [
        'user_id',
        'member_name',
        'amount',
        'service_charge_rate',
        'service_charge',
        'net_amount',
        'kyc_snapshot',
        'status',
        'admin_remark',
        'reviewed_by',
        'requested_at',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'service_charge_rate' => 'decimal:2',
            'service_charge' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'kyc_snapshot' => 'array',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }
}
