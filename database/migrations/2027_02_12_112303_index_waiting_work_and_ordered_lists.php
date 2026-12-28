<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes waiting work, account and assignment lookups, and the newest-first inbox list.
 */
return new class extends Migration
{
    /**
     * Adds indexes for the records selected and ordered together.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->index('account_id');
        });
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->index(['parent_actor_id', 'request_digest']);
        });
        Schema::table('inboxes', static function (Blueprint $table): void {
            $table->index(['created_at', 'id']);
        });

        if (Schema::hasTable('terminal_chats')) {
            DB::statement(<<<'SQL'
                create index terminal_chats_connected_until_index
                on terminal_chats (connected_until) where is_connected
                SQL);
        }

        if (Schema::hasTable('machine_agents')) {
            DB::statement(<<<'SQL'
                create index machine_agents_pending_move_index
                on machine_agents (updated_at) where move is not null
                SQL);
            DB::statement(<<<'SQL'
                create index machine_agents_unreported_wait_index
                on machine_agents (machine_id, id) where ended_at is null and wait_reported_at is null
                SQL);
        }
    }

    /**
     * Drops the indexes while keeping the records.
     */
    public function down(): void
    {
        DB::statement('drop index if exists machine_agents_unreported_wait_index');
        DB::statement('drop index if exists machine_agents_pending_move_index');
        DB::statement('drop index if exists terminal_chats_connected_until_index');
        Schema::table('inboxes', static function (Blueprint $table): void {
            $table->dropIndex(['created_at', 'id']);
        });
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->dropIndex(['parent_actor_id', 'request_digest']);
        });
        Schema::table('agents', static function (Blueprint $table): void {
            $table->dropIndex(['account_id']);
        });
    }
};
