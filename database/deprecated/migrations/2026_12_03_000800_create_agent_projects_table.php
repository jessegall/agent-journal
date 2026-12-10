<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The projects each agent works in, each in its mode, one of them the main one it starts in. Every agent placed in a
 * project gets that project as its main row; the agent's own mode column goes, as its rows hold the mode now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_projects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('mode');
            $table->boolean('is_main');
            $table->timestampTz('created_at');
            $table->unique(['agent_id', 'project_id']);
        });

        DB::statement('CREATE UNIQUE INDEX agent_projects_one_main ON agent_projects (agent_id) WHERE is_main');

        DB::statement(<<<'SQL'
            INSERT INTO agent_projects (id, agent_id, project_id, mode, is_main, created_at)
            SELECT agents.id, agents.id, agents.project_id, agents.workspace_mode, true, now()
            FROM agents
            WHERE agents.project_id IS NOT NULL AND agents.workspace_mode IS NOT NULL
            SQL);

        Schema::table('agents', function (Blueprint $table): void {
            $table->dropColumn('workspace_mode');
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->string('workspace_mode')->nullable();
        });

        Schema::dropIfExists('agent_projects');
    }
};
