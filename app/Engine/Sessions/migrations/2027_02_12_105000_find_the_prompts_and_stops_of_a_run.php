<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gives the prompts, the stops and the native agents of a run an index of their own: they are few among the tools of
     * the run, so finding the newest of them read every tool it used.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            create index driver_run_hook_calls_bounds_index on driver_run_hook_calls (driver_run_id, number)
            where event in ('UserPromptSubmit', 'Stop', 'SubagentStart', 'SubagentStop')
            SQL);
    }
};
