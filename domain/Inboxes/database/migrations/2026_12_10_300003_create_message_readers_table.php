<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who has read a message: one row per reader, gone with its message.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_readers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->constrained('messages')->cascadeOnDelete();
            $table->string('actor_key', 64);
            $table->timestampTz('created_at');
            $table->unique(['message_id', 'actor_key']);
            $table->index('actor_key');
        });
    }
};
