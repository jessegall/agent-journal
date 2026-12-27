<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\ChooseTaskStart\ChooseTaskStartCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChooseTaskStartCommand::class)]
final class ChooseTaskStartTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_an_open_task_is_left_to_a_choice_and_back_to_the_journal(): void
    {
        $task = $this->task();

        $this->assertSame(TaskStart::ByItself, Task::query()->sole()->start);

        $this->dispatch(new ChooseTaskStartCommand($task->id, TaskStart::ByChoice));

        $this->assertSame(TaskStart::ByChoice, Task::query()->sole()->start);

        $this->dispatch(new ChooseTaskStartCommand($task->id, TaskStart::ByItself));

        $this->assertSame(TaskStart::ByItself, Task::query()->sole()->start);
    }

    public function test_a_task_somebody_works_on_goes_on_as_it_was(): void
    {
        $task = $this->task();

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
        $this->dispatch(new ChooseTaskStartCommand($task->id, TaskStart::ByChoice));

        $this->assertSame(TaskStart::ByItself, Task::query()->sole()->start);
    }
}
