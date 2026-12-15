<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[CommandTest(DeleteTaskCommand::class)]
final class DeleteTaskTest extends EngineTestCase
{
    public function test_the_task_goes_with_its_log(): void
    {
        $task = $this->task();

        $this->actor();
        $this->domain(TasksApi::class)->createLog($task->id, CreateTaskLogData::from(['text' => 'Started.']));
        $this->recordEvents();

        $this->dispatch(new DeleteTaskCommand($task->id));

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('task_logs', 0);
        $this->assertRaised(TaskDeleted::class, fn (TaskDeleted $event) => $event->taskId === $task->id);
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));
    }
}
