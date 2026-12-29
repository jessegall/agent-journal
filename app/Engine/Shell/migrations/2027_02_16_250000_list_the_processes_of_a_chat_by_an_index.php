<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A process keeps the subject of its run, and the last ended processes of a subject or an actor come from an index.
 */
return new class extends Migration
{
    /**
     * Copies the subjects of the runs and adds the indexes.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update processes set work_subject = driver_runs.subject
            from driver_runs
            where driver_runs.id = processes.run_id
            SQL);

        foreach (['work_subject', 'actor_id'] as $column) {
            DB::statement(<<<SQL
                create index processes_ended_by_{$column}_index on processes ({$column}, updated_at desc, id desc)
                where source in ('tool', 'journal') and status not in ('queued', 'running')
                SQL);
        }
    }
};
