<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\ChooseTaskStart\ChooseTaskStartCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TasksStartChosen;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseTaskStartCommand::class)]
final class ChooseTaskStartTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsTasks;

    public function test_an_open_task_is_left_to_a_choice_and_back_to_the_journal(): void
    {
        $task = $this->task();

        $this->assertSame(TaskStart::ByItself, Task::query()->sole()->start);

        $this->dispatch(new ChooseTaskStartCommand([$task->id], TaskStart::ByChoice));

        $this->assertSame(TaskStart::ByChoice, Task::query()->sole()->start);

        $this->dispatch(new ChooseTaskStartCommand([$task->id], TaskStart::ByItself));

        $this->assertSame(TaskStart::ByItself, Task::query()->sole()->start);
    }

    public function test_the_tasks_of_a_plan_are_read_and_changed_together(): void
    {
        $taskIds = array_map(fn (): string => $this->task()->id, range(1, 6));
        $command = new ChooseTaskStartCommand($taskIds, TaskStart::ByChoice);

        $this->recordEvents();

        $queries = $this->queriesOn('tasks', fn (): mixed => $this->dispatch($command));
        $reads = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select * from "tasks"'));

        $changes = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'update'));

        $this->assertCount(1, $reads);
        $this->assertCount(1, $changes);
        $this->assertRaisedTimes(TasksStartChosen::class, 1);
        $this->assertSame(6, Task::query()->where('start', TaskStart::ByChoice)->count());
    }

    public function test_a_task_somebody_works_on_goes_on_as_it_was(): void
    {
        $task = $this->task();

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
        $this->dispatch(new ChooseTaskStartCommand([$task->id], TaskStart::ByChoice));

        $this->assertSame(TaskStart::ByItself, Task::query()->sole()->start);
    }
}
