<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksStore;

#[Tests(CreateTaskLogCommand::class)]
final class CreateTaskLogTest extends EngineTestCase
{
    public function test_log_lines_are_numbered_within_their_task(): void
    {
        $task = $this->task();
        $different = $this->task();
        $actor = $this->actor();
        $this->recordEvents();

        $first = $this->dispatch(new CreateTaskLogCommand($actor->getKey(), $task->id, CreateTaskLogData::from(['text' => 'Started.'])));

        $second = $this->dispatch(new CreateTaskLogCommand($actor->getKey(), $task->id, CreateTaskLogData::from([
            'text' => 'Changed the plan.',
            'isImportant' => true,
        ])));

        $elsewhere = $this->dispatch(new CreateTaskLogCommand($actor->getKey(), $different->id, CreateTaskLogData::from(['text' => 'Started.'])));

        $this->assertSame([1, 2, 1], [$first->number, $second->number, $elsewhere->number]);
        $this->assertSame([true, $actor->getKey()], [$second->isImportant, $second->actorId]);
        $this->assertRaised(TaskLogCreated::class);
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksStore::class)->create($this->actor(), CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));
    }
}
