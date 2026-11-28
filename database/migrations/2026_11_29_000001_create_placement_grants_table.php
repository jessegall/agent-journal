<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placement_grants', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // One grant an agent's starts on a linked folder run under; continue, wake and a driver switch load it.
            $table->foreignUlid('agent_id')->unique()->constrained('agents')->restrictOnDelete();
            $table->foreignUlid('project_id')->constrained('projects')->restrictOnDelete();
            $table->ulid('environment_id');
            $table->string('source_type', 16);
            $table->ulid('source_id');
            $table->foreignUlid('host_id')->constrained('hosts')->restrictOnDelete();
            $table->string('daemon_id', 128)->nullable();
            $table->string('root_identity', 64)->nullable();
            $table->unsignedInteger('authority_generation');
            $table->string('access', 64);
            $table->unsignedInteger('runtime_generation');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placement_grants');
    }
};
