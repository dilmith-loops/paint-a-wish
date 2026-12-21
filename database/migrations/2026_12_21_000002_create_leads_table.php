<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('phone', 20);                     // normalised to +947XXXXXXXX
            $table->string('email', 120)->nullable();
            $table->string('city', 60)->nullable();
            $table->string('interest', 20)->default('site_visit');
            $table->string('source', 20)->default('send');  // where the form was opened: send | reveal | tree | home
            $table->foreignId('wish_id')->nullable()->constrained('wishes')->nullOnDelete();
            $table->string('consent_text', 255);
            $table->timestamp('consented_at');
            $table->string('status', 20)->default('new');
            $table->text('notes')->nullable();
            $table->string('utm_source', 60)->nullable();
            $table->string('utm_medium', 60)->nullable();
            $table->string('utm_campaign', 80)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
