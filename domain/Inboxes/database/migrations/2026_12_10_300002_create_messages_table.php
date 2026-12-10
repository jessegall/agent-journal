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
            $table->foreignUlid('answers_message_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->timestampsTz();
            $table->unique(['inbox_id', 'number']);
            $table->index('actor_key');
        });
    }
};
