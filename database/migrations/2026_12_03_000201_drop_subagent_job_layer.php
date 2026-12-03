<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A subagent is an ordinary child agent with an inbox it shares with its parent, so the delegated job layer goes: its
 * tables, the job columns on sessions and messages, the tree's root and depth, and the profiles' delegation and
 * instance settings. An agent keeps its parent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['subagent_job_id', 'id']);
            $table->dropColumn('subagent_job_id');
        });

        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->dropForeign(['subagent_job_id']);
            $table->dropIndex(['subagent_job_id']);
            $table->dropColumn(['subagent_job_id', 'parent_session_id']);
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->dropForeign(['root_agent_id']);
            $table->dropIndex(['root_agent_id', 'id']);
            $table->dropColumn(['root_agent_id', 'depth']);
        });

        Schema::table('session_policies', function (Blueprint $table) {
            $table->dropColumn('delegation_policy');
        });

        Schema::table('profile_revisions', function (Blueprint $table) {
            $table->dropColumn('instances');
        });

        Schema::dropIfExists('subagent_profile_reservations');
        Schema::dropIfExists('subagent_waits');
        Schema::dropIfExists('subagent_origins');
        Schema::dropIfExists('subagent_jobs');
        Schema::dropIfExists('subagent_assignments');
        Schema::dropIfExists('agent_dispatch_requests');
    }

    /**
     * The job layer is not made again: nothing reads it any more.
     */
    public function down(): void {}
};
