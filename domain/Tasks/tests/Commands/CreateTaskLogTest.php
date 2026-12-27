<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateTaskLogCommand::class)]
final class CreateTaskLogTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_log_lines_are_numbered_within_their_task(): void
    {
        $task = $this->task();
        $different = $this->task();
        $actor = $this->actor();

        $this->recordEvents();

        $first = $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new('Started.')));

        $second = $this->dispatch(
            new CreateTaskLogCommand($task->id, CreateTaskLogData::new('Changed the plan.', true)),
        );

        $elsewhere = $this->dispatch(
            new CreateTaskLogCommand($different->id, CreateTaskLogData::new('Started.')),
        );

        $this->assertSame([1, 2, 1], [$first->number, $second->number, $elsewhere->number]);
        $this->assertSame([true, $actor->actorId()], [$second->isImportant, $second->actorId]);
        $this->assertRaised(TaskLogCreated::class);
    }
}
