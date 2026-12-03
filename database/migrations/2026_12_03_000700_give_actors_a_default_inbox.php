<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An actor names its own default inbox: agents and users take a default_inbox_id, filled from the inbox each was bound
 * to by a personal name, and those inboxes lose that name, so no inbox knows whose it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['agents', 'users'] as $table) {
            Schema::table($table, function (Blueprint $actors): void {
                $actors->ulid('default_inbox_id')->nullable()->unique();
                $actors->foreign('default_inbox_id')->references('id')->on('inboxes')->nullOnDelete();
            });
        }

        DB::statement(<<<'SQL'
            UPDATE agents
            SET default_inbox_id = inboxes.id
            FROM inboxes
            WHERE inboxes.name = 'personal:agent:' || agents.id
            SQL);

        DB::statement(<<<'SQL'
            UPDATE users
            SET default_inbox_id = inboxes.id
            FROM inboxes
            WHERE inboxes.name = 'personal:user:' || users.id
            SQL);

        DB::statement(<<<'SQL'
            UPDATE inboxes
            SET name = NULL
            WHERE id IN (SELECT default_inbox_id FROM agents UNION SELECT default_inbox_id FROM users)
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            UPDATE inboxes
            SET name = 'personal:agent:' || agents.id
            FROM agents
            WHERE inboxes.id = agents.default_inbox_id AND inboxes.name IS NULL
            SQL);
        DB::statement(<<<'SQL'
            UPDATE inboxes
            SET name = 'personal:user:' || users.id
            FROM users
            WHERE inboxes.id = users.default_inbox_id AND inboxes.name IS NULL
            SQL);

        foreach (['agents', 'users'] as $table) {
            Schema::table($table, function (Blueprint $actors): void {
                $actors->dropForeign(['default_inbox_id']);
                $actors->dropUnique(['default_inbox_id']);
                $actors->dropColumn('default_inbox_id');
            });
        }
    }
};
