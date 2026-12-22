<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stops the shell calls that still stand as running though their run ended, from before an ended run finished them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $endedRuns = DB::table('driver_runs')->where('is_ended', true)->select('id');

        DB::table('processes')
            ->whereNull('name')
            ->where('status', 'running')
            ->whereIn('run_id', $endedRuns)
            ->update(['status' => 'stopped']);
    }
};
