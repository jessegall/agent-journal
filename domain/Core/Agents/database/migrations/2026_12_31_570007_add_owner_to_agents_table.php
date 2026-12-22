<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives every agent the person it works for: the owner of the chat it was started in.
 */
return new class extends Migration
{
    /**
     * Adds the owner and fills it from the first chat each agent joined.
     */
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->string('owner_actor_id', 26)->nullable()->index();
        });

        DB::statement(<<<'SQL'
            update agents set owner_actor_id = (
                select inboxes.owner_actor_id from inbox_members
                join inboxes on inboxes.id = inbox_members.inbox_id
                where inbox_members.actor_id = agents.actor_id
                and inboxes.owner_actor_id != agents.actor_id
                order by inbox_members.created_at, inbox_members.id
                limit 1
            )
            SQL);
    }
};
