<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A message in an inbox, numbered within it, gone with its inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->string('actor_key', 64);
            $table->unsignedBigInteger('number');
            $table->text('body');
            $table->ulid('answers_message_id')->nullable();
            $table->timestampsTz();
            $table->unique(['inbox_id', 'number']);
            $table->index('actor_key');
        });

        // The message a message answers is one of the same table, keyed once the table and its key exist.
        Schema::table('messages', function (Blueprint $table): void {
            $table->foreign('answers_message_id')->references('id')->on('messages')->nullOnDelete();
        });
    }
};
