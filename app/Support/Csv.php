<?php

namespace App\Support;

class Csv
{
    /** Excel and Sheets run a cell that starts with = + - @ (or a tab/return) as a formula. A leading ' keeps it text. */
    public static function cell(?string $v): ?string
    {
        return $v !== null && $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'".$v : $v;
    }
}
