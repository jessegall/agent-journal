<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setup_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_type');
            $table->string('actor_id');
            $table->string('setup_key');
            $table->string('step_key');
            $table->string('status');
            $table->unsignedInteger('revision');
            $table->unsignedInteger('generation');
            $table->timestampTz('last_active_at')->nullable();
            $table->timestampTz('restarted_at')->nullable();
            $table->timestampTz('dismissed_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['actor_type', 'actor_id', 'setup_key']);
            $table->index(['actor_type', 'actor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setup_runs');
    }
};
