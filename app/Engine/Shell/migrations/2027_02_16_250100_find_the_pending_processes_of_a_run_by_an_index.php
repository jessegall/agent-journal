<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The processes of a run that may still do work come from an index of those alone.
 */
return new class extends Migration
{
    /**
     * Adds the index.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            create index processes_pending_by_run_index on processes (run_id)
            where status in ('queued', 'running')
            SQL);
    }
};
