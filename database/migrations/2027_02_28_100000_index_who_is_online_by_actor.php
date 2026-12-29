<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Finds who is online by the actor, in whose order they are read. It stands in for the index by the presence itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('create index actor_presences_online_actor_index on actor_presences (actor_id) where is_online');
        DB::statement('drop index if exists actor_presences_online_index');
    }

    public function down(): void
    {
        DB::statement('create index actor_presences_online_index on actor_presences (id) where is_online');
        DB::statement('drop index if exists actor_presences_online_actor_index');
    }
};
