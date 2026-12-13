<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A reaction an actor gave a message: one emoji of the journal's set, at most once per actor and emoji.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_reactions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->constrained('messages')->cascadeOnDelete();

            $table->string('actor_id', 64);
            $table->string('reaction', 16);

            $table->timestampTz('created_at');
            $table->unique(['message_id', 'actor_id', 'reaction']);
        });
    }
};
