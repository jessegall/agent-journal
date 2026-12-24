<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Keeps one account per actor and service for every service but GitHub, of which an actor may connect several.
     */
    public function up(): void
    {
        DB::statement('alter table integration_accounts drop constraint integration_accounts_actor_id_provider_unique');

        DB::statement(<<<'SQL'
            create unique index integration_accounts_actor_id_provider_unique on integration_accounts (actor_id, provider)
            where provider <> 'github'
            SQL);
    }
};
