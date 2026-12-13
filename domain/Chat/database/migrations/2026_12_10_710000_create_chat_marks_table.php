<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A chat mark: a short line about what an actor in a chat is doing, drawn between its messages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_marks', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('inbox_id', 26);
            $table->string('actor_id', 64);
            $table->string('type', 16);
            $table->string('subject', 200);

            $table->timestampsTz();
            $table->index(['inbox_id', 'created_at']);
        });
    }
};
