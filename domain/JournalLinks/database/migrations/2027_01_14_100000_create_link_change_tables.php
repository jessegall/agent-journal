<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which messages of a shared chat are the same in both journals, and what changed here that the other journal does not
 * have yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('linked_messages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('journal_link_id')->constrained('journal_links')->cascadeOnDelete();
            $table->string('message_id', 26);
            $table->string('shared_id', 26);
            $table->boolean('is_ours');
            $table->unsignedInteger('revision')->default(1);
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampsTz();

            $table->unique(['journal_link_id', 'shared_id']);
            $table->unique(['journal_link_id', 'message_id']);
        });

        Schema::create('link_changes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('journal_link_id')->constrained('journal_links')->cascadeOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('kind', 32);
            $table->string('message_id', 26);
            $table->unsignedInteger('revision');
            $table->string('actor_id', 26)->nullable();
            $table->string('reaction', 16)->nullable();
            $table->timestampsTz();

            $table->unique(['journal_link_id', 'number']);
            $table->index(['journal_link_id', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_changes');
        Schema::dropIfExists('linked_messages');
    }
};
