<?php

namespace App\Support;

use Illuminate\Http\Request;

class ClientMeta
{
    /** One-way hash of the visitor IP (salted with APP_KEY) for abuse checks without storing the raw IP. */
    public static function ipHash(Request $request): string
    {
        return hash('sha256', $request->ip().'|'.config('app.key'));
    }

    public static function utm(Request $request): array
    {
        return [
            'utm_source' => self::clip($request->input('utm_source'), 60),
            'utm_medium' => self::clip($request->input('utm_medium'), 60),
            'utm_campaign' => self::clip($request->input('utm_campaign'), 80),
        ];
    }

    private static function clip(mixed $v, int $max): ?string
    {
        $v = is_string($v) ? trim(strip_tags($v)) : '';

        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
