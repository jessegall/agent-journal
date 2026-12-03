<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One restart of an agent's running session after one of its settings changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_restarts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignUlid('session_id')->constrained('agent_sessions')->cascadeOnDelete();
            $table->string('turn_id')->nullable();
            $table->json('settings');
            $table->string('stage');
            $table->timestampTz('asked_at');
            $table->timestampTz('kill_due_at');
            $table->timestampTz('kill_asked_at')->nullable();
            $table->timestampTz('applied_at')->nullable();
            $table->timestampTz('settled_at')->nullable();
            $table->string('failure', 300)->nullable();
            $table->timestampsTz();
            $table->index(['agent_id', 'settled_at']);
            $table->index('turn_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_restarts');
    }
};
