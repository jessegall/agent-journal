<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            // The project the agent works in now, which owns its records: the project of its current grant.
            $table->foreignUlid('project_id')->nullable()->index()->constrained('projects')->restrictOnDelete();
            $table->string('profile_key', 64);
            // The grant of the project it works in now; its key is added with agent_project_grants.
            $table->ulid('current_grant_id')->nullable();
            $table->ulid('scratch_host_id')->nullable();
            // The owner's edits of its grants and the agent's switches of its working folder, each its own revision.
            $table->unsignedInteger('project_revision')->default(0);
            $table->unsignedInteger('workspace_revision')->default(0);
            $table->timestampTz('retired_at')->nullable();
            $table->ulid('current_session_id')->nullable();
            $table->unsignedInteger('runtime_generation')->default(0);
            $table->string('driver_type_preference', 16)->nullable();
            $table->timestampsTz();
            // Lets a table name an agent together with its project in one foreign key.
            $table->unique(['id', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};
