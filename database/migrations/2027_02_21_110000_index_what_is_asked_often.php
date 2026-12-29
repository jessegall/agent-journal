<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes what is asked often of tables that grow. A table of a domain that was never on is left out.
 */
return new class extends Migration
{
    /**
     * The indexes of only some rows, by table.
     */
    private const array PARTIAL = [
        'actor_presences' => 'create index actor_presences_online_index on actor_presences (id) where is_online',
        'tasks' => <<<'SQL'
            create index tasks_unfinished_index on tasks (number, status) where status not in ('completed', 'cancelled');
            create index tasks_unknown_place_index on tasks (number) where place = 'unknown'
            SQL,
        'native_occurrences' => <<<'SQL'
            create index native_occurrences_running_index on native_occurrences (child_id) where status = 'running'
            SQL,
        'repository_requests' => <<<'SQL'
            create index repository_requests_waiting_index on repository_requests (inbox_id) where ended_at is null
            SQL,
        'terminal_chats' => <<<'SQL'
            create index terminal_chats_copy_branch_index on terminal_chats (copy_branch) where copy_branch is not null
            SQL,
    ];

    /**
     * The columns of each index of all rows, by table.
     */
    private const array COLUMNS = [
        'uploads' => [['inbox_id', 'created_at']],
        'plans' => [['actor_id', 'number'], ['status']],
        'notes' => [['actor_id']],
        'documents' => [['actor_id']],
        'task_logs' => [['actor_id', 'id']],
        'work_messages' => [['agent_id', 'id']],
        'driver_run_file_changes' => [['native_key', 'created_at', 'id']],
    ];

    /**
     * The indexes a wider one above stands in for, by table.
     */
    private const array REPLACED = [
        'work_messages' => ['agent_id', 'subagent_messages_agent_id_index'],
        'driver_run_file_changes' => ['native_key', 'driver_run_file_changes_native_subagent_key_index'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $name => $indexes) {
            $this->alter($name, static function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as $columns) {
                    $table->index($columns);
                }
            });
        }

        foreach (self::REPLACED as $name => [, $index]) {
            $this->alter($name, static fn (Blueprint $table) => $table->dropIndex($index));
        }

        foreach (self::PARTIAL as $name => $statements) {
            if (Schema::hasTable($name)) {
                DB::unprepared($statements);
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'actor_presences_online_index',
            'tasks_unfinished_index',
            'tasks_unknown_place_index',
            'repository_requests_waiting_index',
            'native_occurrences_running_index',
            'terminal_chats_copy_branch_index',
        ] as $index) {
            DB::statement("drop index if exists {$index}");
        }

        foreach (self::REPLACED as $name => [$column, $index]) {
            $this->alter($name, static fn (Blueprint $table) => $table->index($column, $index));
        }

        foreach (self::COLUMNS as $name => $indexes) {
            $this->alter($name, static function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as $columns) {
                    $table->dropIndex($columns);
                }
            });
        }
    }

    /**
     * Changes the table when it is there.
     *
     * @param  Closure(Blueprint): mixed  $change
     */
    private function alter(string $table, Closure $change): void
    {
        if (Schema::hasTable($table)) {
            Schema::table($table, $change);
        }
    }
};
