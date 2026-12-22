<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NftSlot extends Model
{
    protected $fillable = [
        'slot_number',
        'slot_code',
        'total_nfts',
        'sold_nfts',
        'status',
        'release_mode',
        'released_by',
        'released_at',
        'sold_out_at',
    ];

    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
            'total_nfts' => 'integer',
            'sold_nfts' => 'integer',
            'released_at' => 'datetime',
            'sold_out_at' => 'datetime',
        ];
    }

    public function getAvailableNftsAttribute(): int
    {
        return max(0, $this->total_nfts - $this->sold_nfts);
    }
}
