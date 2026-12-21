<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Simple key/value settings that admins can change without a deploy. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = Cache::rememberForever('setting:'.$key, fn () => static::find($key)?->value);

        return $value ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('setting:'.$key);
    }

    /** Added to the real number of wishes on the public counter. */
    public static function countOffset(): int
    {
        return (int) static::get('wish_count_offset', config('wishes.count_offset'));
    }

    /** The number the home page shows: real wishes plus the admin's offset, never below 0. */
    public static function publicWishCount(): int
    {
        return max(0, Wish::count() + static::countOffset());
    }
}
