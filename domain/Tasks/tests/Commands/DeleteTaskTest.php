<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Resources\TaskResource;

#[CommandTest(DeleteTaskCommand::class)]
final class DeleteTaskTest extends EngineTestCase
{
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

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
    }
}
