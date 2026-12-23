<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UndoTaskProjects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskProjectChoice;
use Domain\Tasks\Support\TaskAccess;
use Generator;

#[Handles(UndoTaskProjectsCommand::class)]
final readonly class UndoTaskProjectsHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access) {}

    /**
     * Leaves the tasks without a chosen project again, but for those whose project was changed since.
     *
     * @param  UndoTaskProjectsCommand  $command
     * @param  TaskProjectChoice  $choice
     * @param  Actor  $actor
     * @return Generator<int, WithdrawTaskNotice>
     */
    public function handle(UndoTaskProjectsCommand $command, TaskProjectChoice $choice, Actor $actor): Generator
    {
        $this->access->assertIsUser($actor);

        $tasks = Task::query()->whereKey(
            array_keys($choice->task_changes),
        )->lowestNumberFirst()->lockForUpdate()->get();

        foreach ($tasks->filter($choice->stillHolds(...)) as $task) {
            $task->forgetProject();

            yield from WithdrawTaskNotice::whenStarted($task);
        }

        $choice->delete();
    }
}
