<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The projects each session works in, fixed when it opens: each project's folder and mode, the agent's own worktree
 * folder in it when it works in one, which one the session starts in, when its container took the project and gave it
 * back, and the Git commit and branch the session found it at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_projects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->constrained('agent_sessions')->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->ulid('folder_id');
            $table->string('mode');
            $table->boolean('is_main');
            $table->string('worktree')->nullable();
            $table->timestampTz('admitted_at')->nullable();
            $table->timestampTz('released_at')->nullable();
            $table->string('start_commit', 64)->nullable();
            $table->string('start_branch')->nullable();
            $table->timestampTz('created_at');
            $table->unique(['session_id', 'project_id']);
            $table->index(['project_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_projects');
    }
};
