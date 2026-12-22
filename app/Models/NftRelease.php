<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NftRelease extends Model
{
    protected $fillable = [
        'mode',
        'slots_created',
        'slot_range',
        'admin_id',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'slots_created' => 'integer',
            'released_at' => 'datetime',
        ];
    }
}
