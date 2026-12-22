<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $row = static::query()->find($key);

            return $row ? $row->value : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
        );
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $val = static::getValue($key);
        if ($val === null) {
            return $default;
        }

        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }
}
