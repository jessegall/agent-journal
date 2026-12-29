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

#[TestSubject('domain/Tasks/database/migrations/2027_02_27_110000_keep_since_when_a_task_waits_and_when_it_ended.php')]
final class KeepWhenATaskWaitedAndEndedTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_a_task_that_ended_before_gets_the_moment_of_its_last_change(): void
    {
        $taskId = $this->task()->id;
        $file = 'domain/Tasks/database/migrations/2027_02_27_110000_keep_since_when_a_task_waits_and_when_it_ended.php';
        $migration = require base_path($file);

        DB::statement('alter table tasks drop column ended_at, drop column waiting_since');

        $this->completeAsBefore($taskId);

        $migration->up();

        $task = Task::query()->findOrFail($taskId);

        $this->assertTrue($task->ended_at->isDefined());
        $this->assertTrue($task->waiting_since->isEmpty());
    }

    /**
     * Marks the task done as the version before did, without a moment.
     */
    #[WritesRecords('a task that ended in the version before, which kept no moment')]
    private function completeAsBefore(string $taskId): void
    {
        DB::table('tasks')->where('id', $taskId)->update(['status' => TaskStatus::Completed->value]);
    }
}
