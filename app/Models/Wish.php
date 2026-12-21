<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Wish extends Model
{
    protected $fillable = [
        'code', 'to_name', 'from_name', 'message', 'shade', 'on_tree', 'hidden',
        'reply_to_id', 'utm_source', 'utm_medium', 'utm_campaign', 'ip_hash',
    ];

    protected function casts(): array
    {
        return ['on_tree' => 'boolean', 'hidden' => 'boolean', 'shade' => 'string'];
    }

    protected static function booted(): void
    {
        static::creating(function (Wish $wish) {
            if (! $wish->code) {
                do {
                    $code = Str::random(10);
                } while (static::where('code', $code)->exists());
                $wish->code = $code;
            }
        });
    }

    public function scopeOnTree($query)
    {
        return $query->where('on_tree', true)->where('hidden', false);
    }

    public function shadeInfo(): array
    {
        return config('wishes.shades')[$this->shade] ?? ['name' => 'Unknown', 'code' => (string) $this->shade, 'hex' => '#cccccc', 'family' => ''];
    }

    public function url(): string
    {
        return url('w/'.$this->code);
    }

    /** Shape the front end expects (same keys as the old ?w= links). */
    public function toClient(): array
    {
        return ['id' => $this->id, 'c' => $this->code, 't' => $this->to_name, 'm' => $this->message, 'f' => $this->from_name, 's' => $this->shade];
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Wish::class, 'reply_to_id');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
