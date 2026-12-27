<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteTaskCommand::class)]
final class DeleteTaskTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_the_task_goes_with_its_log(): void
    {
        $task = $this->task();

        $this->actor();
        $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: 'Started.')));
        $this->recordEvents();

        $this->dispatch(new DeleteTaskCommand($task->id));

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('task_logs', 0);
        $this->assertRaised(TaskDeleted::class, fn (TaskDeleted $event) => $event->taskId === $task->id);
    }
}
