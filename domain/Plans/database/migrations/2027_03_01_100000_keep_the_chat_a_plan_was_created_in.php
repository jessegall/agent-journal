<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps a plan's main actor and its creation chat when known.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->ulid('created_in_inbox_id')->nullable()->index();
            $table->ulid('main_actor_id')->nullable();
        });

        DB::statement(<<<'SQL'
            WITH RECURSIVE ancestry (owner_id, actor_id, parent_id) AS (
                SELECT actor_id, actor_id, parent_id
                FROM agents
                WHERE actor_id IN (SELECT actor_id FROM plans)
                UNION ALL
                SELECT ancestry.owner_id, parent.actor_id, parent.parent_id
                FROM ancestry
                JOIN agents AS parent ON parent.id = ancestry.parent_id
            )
            UPDATE plans
            SET main_actor_id = COALESCE(
                (SELECT actor_id FROM ancestry WHERE owner_id = plans.actor_id AND parent_id IS NULL),
                plans.actor_id
            )
            SQL);

        Schema::table('plans', function (Blueprint $table): void {
            $table->ulid('main_actor_id')->nullable(false)->change();
            $table->index('main_actor_id');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropIndex(['created_in_inbox_id']);
            $table->dropIndex(['main_actor_id']);
            $table->dropColumn(['created_in_inbox_id', 'main_actor_id']);
        });
    }
};
