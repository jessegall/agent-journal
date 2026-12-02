<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The facts of delegated work that outlive every stack: an owner's assignment to a root agent, each job delegated
 * under it, a parent's wait on its children and every brief, release or outcome to deliver. Existing rows stay as
 * they are; every installation starts with none of these facts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subagent_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('actor_type', 32);
            $table->char('actor_id', 26);
            $table->foreignUlid('root_agent_id')->constrained('agents');
            $table->char('authorizing_message_id', 26);
            $table->timestampTz('opened_at');
            $table->timestampTz('deadline_at');
            $table->timestampTz('closed_at')->nullable();
            $table->unsignedSmallInteger('starts_used')->default(0);
            $table->unique(['root_agent_id', 'authorizing_message_id']);
        });

        DB::statement(
            'create unique index subagent_assignments_one_open_per_root on subagent_assignments (root_agent_id) '
            .'where closed_at is null',
        );

        Schema::create('subagent_jobs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assignment_id')->constrained('subagent_assignments');
            $table->char('authorizing_parent_job_id', 26)->nullable();
            $table->foreignUlid('parent_agent_id')->constrained('agents');
            $table->foreignUlid('child_agent_id')->constrained('agents');
            $table->char('issuing_session_id', 26);
            $table->char('inbox_id', 26);
            $table->char('brief_message_id', 26);
            $table->char('project_id', 26)->nullable();
            $table->string('committed_sha', 64)->nullable();
            $table->unsignedInteger('folder_generation')->nullable();
            $table->char('allocation_id', 26)->nullable();
            $table->json('admitted_policy');
            $table->string('outcome', 32)->nullable();
            $table->string('reason', 1000)->nullable();
            $table->char('report_message_id', 26)->nullable();
            $table->timestampTz('deadline_at');
            $table->timestampTz('launch_due_at')->nullable();
            $table->timestampTz('cleanup_due_at')->nullable();
            $table->timestampTz('settled_at')->nullable();
            $table->timestampTz('acknowledged_at')->nullable();
            $table->string('delivery_key', 64);
            $table->timestampsTz();
            $table->index(['launch_due_at', 'id']);
            $table->index(['cleanup_due_at', 'id']);
        });

        DB::statement(
            'create unique index subagent_jobs_one_unresolved_per_child on subagent_jobs (child_agent_id) '
            .'where settled_at is null',
        );
        DB::statement(
            'create index subagent_jobs_open_by_deadline on subagent_jobs (deadline_at, id) where settled_at is null',
        );

        Schema::create('subagent_waits', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assignment_id')->constrained('subagent_assignments');
            $table->char('parent_work_id', 26);
            $table->unsignedInteger('revision')->default(0);
            $table->json('members');
            $table->string('release_origin_key', 128)->nullable();
            $table->timestampsTz();
            $table->unique(['assignment_id', 'parent_work_id']);
        });

        Schema::create('subagent_origins', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('job_id')->constrained('subagent_jobs');
            $table->string('work_key', 128)->unique();
            $table->string('origin_type', 32);
            $table->text('prompt');
            $table->char('issuing_session_id', 26);
            $table->string('delivery_state', 32);
            $table->unsignedSmallInteger('retry_count')->default(0);
            $table->timestampsTz();
        });

        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->foreign('subagent_job_id')->references('id')->on('subagent_jobs');
            $table->index('subagent_job_id');
        });
    }

    public function down(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->dropForeign(['subagent_job_id']);
            $table->dropIndex(['subagent_job_id']);
        });
        Schema::dropIfExists('subagent_origins');
        Schema::dropIfExists('subagent_waits');
        Schema::dropIfExists('subagent_jobs');
        Schema::dropIfExists('subagent_assignments');
    }
};
