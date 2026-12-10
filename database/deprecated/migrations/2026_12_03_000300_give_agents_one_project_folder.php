<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An agent holds one project folder and its mode, so grants and moves go: each agent keeps its grant's mode, one with a
 * read-only folder grant starts in scratch, and a project with no folder only scopes its agents' records.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', $this->addMode(...));
        DB::statement(<<<'SQL'
            UPDATE agents SET workspace_mode = g.mode
            FROM agent_project_grants g
            WHERE g.id = agents.current_grant_id AND g.agent_id = agents.id
                AND (g.access = 'writable' OR g.source_type = 'installation')
            SQL);
        DB::statement('UPDATE agents SET project_id = NULL WHERE workspace_mode IS NULL AND current_grant_id IS NOT NULL');
        Schema::table('agents', $this->dropGrantKey(...));
        Schema::dropIfExists('agent_project_changes');
        Schema::dropIfExists('agent_project_grants');
    }

    /**
     * Grants and moves are not made again: nothing reads them any more.
     */
    public function down(): void {}

    private function addMode(Blueprint $table): void
    {
        $table->string('workspace_mode', 16)->nullable();
    }

    private function dropGrantKey(Blueprint $table): void
    {
        $table->dropForeign(['current_grant_id']);
        $table->dropColumn('current_grant_id');
    }
};
