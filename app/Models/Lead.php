<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    protected $fillable = [
        'name', 'phone', 'email', 'city', 'interest', 'source', 'wish_id', 'consent_text', 'consented_at',
        'status', 'notes', 'utm_source', 'utm_medium', 'utm_campaign', 'ip_hash', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['consented_at' => 'datetime'];
    }

    public function wish(): BelongsTo
    {
        return $this->belongsTo(Wish::class);
    }

    /** Accepts 0771234567, 771234567, +94 77 123 4567, 0094771234567. Returns +94771234567 or null. */
    public static function normalisePhone(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if (preg_match('/^(?:0094|94|0)?(7\d{8})$/', $digits, $m)) {
            return '+94'.$m[1];
        }

        return null;
    }

    public function statusLabel(): string
    {
        return config('wishes.lead_statuses')[$this->status] ?? $this->status;
    }

    public function interestLabel(): string
    {
        return config('wishes.lead_interests')[$this->interest] ?? $this->interest;
    }

    /** Contacts from the "Paint a wish" sheet have no name until they paint their wish. */
    public function displayName(): string
    {
        return $this->name ?: 'No name yet';
    }

    /** Where the person gave their details, in plain words for the admin. */
    public function sourceLabel(): string
    {
        return match ($this->source) {
            'home' => 'Paint a Christmas Wish button',
            'reveal' => $this->interest === 'wish_sender' ? 'Paint a wish back' : 'Wish reveal screen',
            'send' => 'Send screen',
            'tree' => 'Wish Tree',
            default => ucfirst((string) $this->source),
        };
    }
}
