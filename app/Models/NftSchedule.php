<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NftSchedule extends Model
{
    protected $primaryKey = 'slot_number';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'slot_number',
        'nfts_per_slot',
        'total_nfts',
        'matures_at_slot',
        'unit_price',
        'return_per_nft',
    ];

    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
            'nfts_per_slot' => 'integer',
            'total_nfts' => 'integer',
            'matures_at_slot' => 'integer',
            'unit_price' => 'decimal:2',
            'return_per_nft' => 'decimal:2',
        ];
    }
}
