<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gives the columns the type of the ids they hold. Compared with another type Postgres cannot use their index.
     */
    public function up(): void
    {
        DB::statement('alter table driver_runs alter column actor_id type char(26)');

        DB::statement(<<<'SQL'
            alter table processes
                alter column actor_id type char(26),
                alter column run_id type char(26)
            SQL);
    }
};
