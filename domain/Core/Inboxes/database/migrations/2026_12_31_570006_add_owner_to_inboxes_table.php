<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives every chat an owner: the person it is for, whose integrations the agents in it may use.
 */
return new class extends Migration
{
    /**
     * Adds the owner and gives each chat that has one its first member, the one who started it.
     */
    public function up(): void
    {
        Schema::table('inboxes', function (Blueprint $table): void {
            $table->string('owner_actor_id', 26)->nullable()->index();
        });

        DB::statement(<<<'SQL'
            update inboxes set owner_actor_id = (
                select actor_id from inbox_members
                where inbox_members.inbox_id = inboxes.id
                order by created_at, id
                limit 1
            )
            SQL);
    }
};
