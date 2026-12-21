<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();          // unguessable short code used in /w/{code}
            $table->string('to_name', 40);
            $table->string('from_name', 40);
            $table->string('message', 280);
            $table->unsignedTinyInteger('shade');           // index into config('wishes.shades')
            $table->boolean('on_tree')->default(true);      // sender agreed to add the colour to the public tree
            $table->boolean('hidden')->default(false);      // admin moderation: removed from the tree
            $table->foreignId('reply_to_id')->nullable()->constrained('wishes')->nullOnDelete();
            $table->unsignedInteger('opens')->default(0);
            $table->string('utm_source', 60)->nullable();
            $table->string('utm_medium', 60)->nullable();
            $table->string('utm_campaign', 80)->nullable();
            $table->string('ip_hash', 64)->nullable();      // hashed, never the raw IP
            $table->timestamps();
            $table->index(['on_tree', 'hidden', 'id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishes');
    }
};
