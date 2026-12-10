<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_worktrees', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('environment_id')->constrained('project_environments')->restrictOnDelete();
            $table->foreignUlid('agent_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('folder_generation');
            $table->string('branch');
            $table->string('base_commit', 64)->nullable();
            $table->string('relative_path');
            $table->string('status', 16);
            $table->ulid('operation_id');
            $table->string('diagnostic')->nullable();
            $table->timestampsTz();
            $table->unique(['project_id', 'environment_id', 'agent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_worktrees');
    }
};
