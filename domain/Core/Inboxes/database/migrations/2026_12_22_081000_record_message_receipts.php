<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What each member did with a message: when it first read it, the turn it was last shown in and when it was answered;
 * and the turn a reply ended, with the hook call that closed it, written once per writer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->ulid('turn_id')->nullable();
            $table->ulid('closing_hook_id')->nullable();

            $table->unique(['actor_id', 'turn_id']);
            $table->unique(['actor_id', 'closing_hook_id']);
        });

        Schema::create('message_receipts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->constrained('messages')->cascadeOnDelete();
            $table->string('actor_id', 64);
            $table->timestampTz('first_read_at');

            $table->ulid('last_run_id')->nullable();
            $table->ulid('last_turn_id')->nullable();

            $table->timestampTz('answered_at')->nullable();
            $table->ulid('answer_id')->nullable();
            $table->timestampsTz();
            $table->unique(['message_id', 'actor_id']);
            $table->index(['actor_id', 'last_turn_id']);
        });
    }
};
