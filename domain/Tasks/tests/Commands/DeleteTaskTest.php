<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(DeleteTaskCommand::class)]
final class DeleteTaskTest extends EngineTestCase
{
    public function test_the_task_goes_with_its_log(): void
    {
        $task = $this->task();
        $this->domain(TasksDomain::class)->createLog($this->actor(), $task->id, new CreateTaskLogData('Started.'));
        $this->recordEvents();

        $this->dispatch(new DeleteTaskCommand($this->actor()->getKey(), $task->id));

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('task_logs', 0);
        $this->assertRaised(TaskDeleted::class, fn (TaskDeleted $event) => $event->taskId === $task->id);
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
