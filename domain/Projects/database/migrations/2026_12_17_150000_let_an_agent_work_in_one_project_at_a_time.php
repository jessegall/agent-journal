<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ends every active checkout of an agent but its newest, then lets an agent have one active checkout in all projects.
     */
    public function up(): void
    {
        DB::statement("update project_checkouts set status = 'ended' where status <> 'ended' and id not in (select distinct on (actor_id) id from project_checkouts where status <> 'ended' order by actor_id, created_at desc)");
        DB::statement('drop index if exists project_checkouts_one_active');
        DB::statement("create unique index project_checkouts_one_active on project_checkouts (actor_id) where status <> 'ended'");
    }
};
