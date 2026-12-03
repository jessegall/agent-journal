<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Projects have no environments any more: activity is kept by project, a worktree belongs to one project and agent,
 * and the environments and the users' grants on them are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_entries', $this->dropActivityEnvironment(...));
        Schema::table('project_worktrees', $this->keyWorktreesByAgent(...));
        Schema::dropIfExists('environment_user_grants');
        Schema::dropIfExists('project_environments');
    }

    /**
     * Environments are not made again: nothing reads them any more.
     */
    public function down(): void {}

    private function dropActivityEnvironment(Blueprint $table): void
    {
        $table->dropIndex(['environment_id']);
        $table->dropColumn('environment_id');
    }

    private function keyWorktreesByAgent(Blueprint $table): void
    {
        $table->dropUnique(['project_id', 'environment_id', 'agent_id']);
        $table->dropForeign(['environment_id']);
        $table->dropColumn('environment_id');
        $table->unique(['project_id', 'agent_id']);
    }
};
