<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A committed fact a durable listener still has to take: written in the fact's own transaction, delivered after the
 * commit and retried until the listener has it; its fields are erased once it is taken.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_fact_deliveries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('subscriber');
            $table->string('fact_type');
            $table->unsignedInteger('fact_version');
            $table->string('occurrence_id');
            $table->jsonb('fields')->nullable();
            $table->string('status');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestampTz('due_at');
            $table->timestampTz('claimed_until')->nullable();
            $table->text('last_failure')->nullable();
            $table->timestampsTz();

            $table->unique(['subscriber', 'fact_type', 'occurrence_id']);
            $table->index(['status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_fact_deliveries');
    }
};
