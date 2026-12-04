<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A task is held only through its own assignment: a task an inbox holds whose current run an actor holds is assigned
 * to that actor, then the run assignments go.
 */
return new class extends Migration
{
    private const string TASK_TYPE = 'tasks.task';

    private const string RUN_TYPE = 'tasks.task-run';

    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE assignments AS task_assignment
            SET holder_type = run_assignment.holder_type, holder_id = run_assignment.holder_id
            FROM assignments AS run_assignment
            JOIN task_runs ON task_runs.id = run_assignment.record_id
            WHERE run_assignment.record_type = ?
                AND task_assignment.record_type = ?
                AND task_assignment.record_id = task_runs.task_id
                AND task_assignment.holder_type = 'inbox'
            SQL, [self::RUN_TYPE, self::TASK_TYPE]);

        DB::table('assignments')->where('record_type', self::RUN_TYPE)->delete();
    }
};
