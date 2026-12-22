<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EwalletTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'counterparty_user_id',
        'counterparty_name',
        'direction',
        'type',
        'amount',
        'balance_after',
        'audit_note',
        'status',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }
}
