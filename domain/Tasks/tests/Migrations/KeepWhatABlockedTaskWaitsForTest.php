<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Migrations;

use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Tasks/database/migrations/2027_02_17_100000_keep_what_a_blocked_task_waits_for.php')]
final class KeepWhatABlockedTaskWaitsForTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_a_task_blocked_before_shows_its_outcome_as_reason_and_that_it_needs_a_user(): void
    {
        $taskId = $this->task()->id;
        $old = base_path('domain/Tasks/database/migrations/2027_02_17_100000_keep_what_a_blocked_task_waits_for.php');
        $later = base_path('domain/Tasks/database/migrations/2027_02_19_100100_keep_why_a_check_could_not_run.php');
        $migration = require $old;
        $problems = require $later;

        $problems->down();
        $migration->down();
        $this->blockAsBefore($taskId, 'Waits for the new key.');
        $migration->up();
        $problems->up();

        $task = Task::query()->findOrFail($taskId);
        $this->assertSame('Waits for the new key.', $task->blocked_reason->getOrElse(''));
        $this->assertTrue($task->outcome->isEmpty());
        $this->assertSame([__('tasks.holder.needed')], array_column($task->waitLines(), 'text'));
    }

    /**
     * Blocks the task as the version before did, with its reason as its outcome.
     */
    #[WritesRecords('a task blocked as the version before did, which no command does any more')]
    private function blockAsBefore(string $taskId, string $reason): void
    {
        DB::table('tasks')->where('id', $taskId)->update([
            'status' => TaskStatus::Blocked->value,
            'outcome' => $reason,
        ]);
    }
}
