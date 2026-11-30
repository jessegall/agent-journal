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
        Schema::create('agents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->foreignUlid('project_id')->nullable()->index()->constrained('projects')->restrictOnDelete();
            $table->string('profile_key', 64);
            // The workspace the agent uses for its next start, when it has a project.
            $table->ulid('environment_id')->nullable()->index();
            $table->string('source_type', 16)->nullable();
            $table->ulid('source_id')->nullable();
            $table->string('workspace_mode', 16)->nullable();
            $table->ulid('scratch_host_id')->nullable();
            $table->unsignedInteger('project_revision')->default(0);
            $table->timestampTz('retired_at')->nullable();
            $table->ulid('current_session_id')->nullable();
            $table->unsignedInteger('runtime_generation')->default(0);
            $table->string('driver_type_preference', 16)->nullable();
            $table->timestampsTz();
            // Lets a table name an agent together with its project in one foreign key.
            $table->unique(['id', 'project_id']);
            $table->index(['source_type', 'source_id']);
            // The environment is one of the agent's own project.
            $table->foreign(['environment_id', 'project_id'])
                ->references(['id', 'project_id'])
                ->on('project_environments')
                ->restrictOnDelete();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE agents ADD CONSTRAINT agents_workspace_all_or_none
            CHECK (num_nonnulls(project_id, environment_id, source_type, source_id, workspace_mode) IN (0, 5))
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};
