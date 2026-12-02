<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who an agent was delegated by, the root of its tree and how deep it sits, never changed after creation; every agent
 * made before is a root of its own. A session started for a delegated job names that job, its key bound later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->char('parent_agent_id', 26)->nullable();
            $table->char('root_agent_id', 26)->nullable();
            $table->unsignedSmallInteger('depth')->default(0);
            $table->foreign('parent_agent_id')->references('id')->on('agents');
            $table->foreign('root_agent_id')->references('id')->on('agents');
            $table->index(['parent_agent_id', 'id']);
            $table->index(['root_agent_id', 'id']);
        });

        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->char('subagent_job_id', 26)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->dropColumn('subagent_job_id');
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->dropForeign(['parent_agent_id']);
            $table->dropForeign(['root_agent_id']);
            $table->dropIndex(['parent_agent_id', 'id']);
            $table->dropIndex(['root_agent_id', 'id']);
            $table->dropColumn(['parent_agent_id', 'root_agent_id', 'depth']);
        });
    }
};
