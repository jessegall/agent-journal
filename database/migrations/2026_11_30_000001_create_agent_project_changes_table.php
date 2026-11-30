<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The owner's desired access of an agent to one project, until it is applied to the agent's grant.
        Schema::create('agent_project_changes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('agent_id')->constrained('agents')->restrictOnDelete();
            $table->ulid('request_id');
            $table->ulid('session_id')->nullable()->index();
            $table->ulid('project_id');
            $table->string('access', 16);
            $table->ulid('environment_id')->nullable();
            $table->string('source_type', 16)->nullable();
            $table->ulid('source_id')->nullable();
            $table->string('workspace_mode', 16)->nullable();
            $table->string('stage', 16);
            $table->text('failure_reason')->nullable();
            $table->timestampsTz();

            $table->index(['agent_id', 'project_id']);
        });

        // Off names no workspace; read only and writable name the whole workspace.
        DB::statement(<<<'SQL'
            ALTER TABLE agent_project_changes ADD CONSTRAINT agent_project_changes_workspace_follows_access
            CHECK (num_nonnulls(environment_id, source_type, source_id, workspace_mode)
                = CASE WHEN access = 'off' THEN 0 ELSE 4 END)
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX agent_project_changes_one_pending
            ON agent_project_changes (agent_id, project_id) WHERE stage = 'pending'
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_project_changes');
    }
};
