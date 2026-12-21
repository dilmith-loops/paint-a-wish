<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wishes used to store a position (0-11) in a 12-shade list. They now store the
 * Asian Paints Causeway shade code, so any catalogue shade can be picked.
 * (Changes the column in place: no rename, so it works on older MariaDB too.)
 */
return new class extends Migration
{
    private const LEGACY = ['X122', '7653', 'X103', '8100', '8063', '8254', '8599', '7361', '8701', '7774', '8295', '7549'];

    public function up(): void
    {
        Schema::table('wishes', function (Blueprint $table) {
            $table->string('shade', 16)->change();
        });
        if (! DB::table('wishes')->exists()) {
            return; // fresh install: nothing to convert
        }
        foreach (self::LEGACY as $i => $code) {
            DB::table('wishes')->where('shade', (string) $i)->update(['shade' => $code]);
        }
    }

    public function down(): void
    {
        foreach (self::LEGACY as $i => $code) {
            DB::table('wishes')->where('shade', $code)->update(['shade' => (string) $i]);
        }
        DB::table('wishes')->whereNotIn('shade', array_map('strval', array_keys(self::LEGACY)))->update(['shade' => '0']);
        Schema::table('wishes', function (Blueprint $table) {
            $table->unsignedTinyInteger('shade')->change();
        });
    }
};
