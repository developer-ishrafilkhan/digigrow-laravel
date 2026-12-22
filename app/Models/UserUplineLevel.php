<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserUplineLevel extends Model
{
    protected $fillable = [
        'ancestor_user_id',
        'member_user_id',
        'member_user_name',
        'sponsor_id',
        'sponsor_name',
        'level',
        'registration_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'registration_date' => 'date',
            'level' => 'integer',
        ];
    }

    public function ancestor()
    {
        return $this->belongsTo(User::class, 'ancestor_user_id', 'user_id');
    }

    public function member()
    {
        return $this->belongsTo(User::class, 'member_user_id', 'user_id');
    }
}
