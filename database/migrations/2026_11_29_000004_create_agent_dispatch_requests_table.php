<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_dispatch_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // A subagent a parent requested on another project, waiting for its owner; it is decided once.
            $table->foreignUlid('parent_agent_id')->constrained('agents')->restrictOnDelete();
            $table->ulid('parent_session_id');
            $table->foreignUlid('project_id')->constrained('projects')->restrictOnDelete();
            $table->string('source_type', 16);
            $table->ulid('source_id');
            $table->string('workspace_mode', 16);
            $table->string('profile_key', 64);
            $table->string('name', 120);
            $table->text('work');
            $table->ulid('start_request_id')->unique();
            $table->string('digest', 64);
            $table->string('decision', 16)->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
            $table->index('parent_agent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_dispatch_requests');
    }
};
