<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Contacts captured before painting a wish have a phone number but no name yet.
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('name', 80)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('name', 80)->nullable(false)->change();
        });
    }
};
