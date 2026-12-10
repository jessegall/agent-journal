<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An agent's access to one project: absence means off; each grant names the workspace it works in there.
        Schema::create('agent_project_grants', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained('projects')->restrictOnDelete();
            $table->ulid('environment_id');
            $table->string('source_type', 16);
            $table->ulid('source_id');
            $table->string('mode', 16);
            $table->string('access', 16);
            $table->timestampsTz();

            $table->unique(['agent_id', 'project_id']);
            $table->index(['source_type', 'source_id']);
            // The environment is one of the grant's own project.
            $table->foreign(['environment_id', 'project_id'])
                ->references(['id', 'project_id'])
                ->on('project_environments')
                ->restrictOnDelete();
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->foreign('current_grant_id')->references('id')->on('agent_project_grants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropForeign(['current_grant_id']);
        });
        Schema::dropIfExists('agent_project_grants');
    }
};
