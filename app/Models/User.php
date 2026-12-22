<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'legacy_sno',
        'user_id',
        'user_name',
        'email',
        'contact',
        'profile_image',
        'password',
        'role',
        'sponsor_id',
        'sponsor_name',
        'ewallet_balance',
        'level_income_total',
        'rewards_total',
        'status',
        'registration_date',
        'activation_date',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'ewallet_balance' => 'decimal:2',
            'level_income_total' => 'decimal:2',
            'rewards_total' => 'decimal:2',
            'registration_date' => 'date',
            'activation_date' => 'date',
        ];
    }

    public function getNameAttribute(): string
    {
        return $this->user_name;
    }

    public function getProfileImageUrlAttribute(): string
    {
        $path = trim((string) $this->profile_image);
        if ($path !== '') {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }
            if (file_exists(public_path($path))) {
                return asset($path);
            }
        }

        $name = trim((string) ($this->user_name ?: $this->user_id ?: 'DG'));
        $parts = preg_split('/\s+/', $name) ?: [$name];
        $initials = strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : mb_substr($parts[0], 1, 1)));
        if ($initials === '') {
            $initials = 'DG';
        }

        $palettes = [
            ['#f59e0b', '#b45309'],
            ['#fbbf24', '#d97706'],
            ['#d97706', '#92400e'],
        ];
        $idx = abs(crc32((string) $this->user_id)) % count($palettes);
        [$c1, $c2] = $palettes[$idx];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%" stop-color="' . $c1 . '"/>'
            . '<stop offset="100%" stop-color="' . $c2 . '"/>'
            . '</linearGradient></defs>'
            . '<rect width="128" height="128" rx="64" fill="url(#g)"/>'
            . '<text x="50%" y="53%" dominant-baseline="middle" text-anchor="middle" '
            . 'font-family="Inter,Segoe UI,sans-serif" font-size="48" font-weight="800" fill="#ffffff">'
            . htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function sponsor()
    {
        return $this->belongsTo(self::class, 'sponsor_id', 'user_id');
    }

    public function directReferrals()
    {
        return $this->hasMany(self::class, 'sponsor_id', 'user_id');
    }

    public function activeDirectReferrals()
    {
        return $this->directReferrals()->where('status', 'Active');
    }

    public function kyc()
    {
        return $this->hasOne(KycDetail::class, 'user_id', 'user_id');
    }

    public function walletTransactions()
    {
        return $this->hasMany(EwalletTransaction::class, 'user_id', 'user_id');
    }

    public function deposits()
    {
        return $this->hasMany(Deposit::class, 'user_id', 'user_id');
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class, 'user_id', 'user_id');
    }

    public function nftPurchases()
    {
        return $this->hasMany(NftPurchase::class, 'user_id', 'user_id');
    }

    public function levelIncomes()
    {
        return $this->hasMany(LevelIncome::class, 'beneficiary_user_id', 'user_id');
    }

    public function rewardClaims()
    {
        return $this->hasMany(RewardClaim::class, 'user_id', 'user_id');
    }

    /** Newest member first. Imported members follow their original S.No.; anyone who joined later ranks above them. */
    public function scopeNewestFirst(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->orderByRaw('CASE WHEN legacy_sno IS NULL THEN 1 ELSE 0 END DESC')
            ->orderByDesc('legacy_sno')
            ->orderByDesc('id');
    }
}
