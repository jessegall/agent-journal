<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UndoTaskProjects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskProjectChoice;
use Domain\Tasks\Support\TaskAccess;

#[Handles(UndoTaskProjectsCommand::class)]
final readonly class UndoTaskProjectsHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access) {}

    /**
     * Leaves the tasks without a chosen project again, but for those whose project was changed since.
     */
    public function handle(TaskProjectChoice $choice, Actor $actor): void
    {
        $this->access->assertIsUser($actor);

        $tasks = Task::query()->whereKey(
            array_keys($choice->task_changes),
        )->lowestNumberFirst()->lockForUpdate()->get();

        foreach ($tasks->filter($choice->stillHolds(...)) as $task) {
            $task->forgetProject();
        }

        $choice->delete();
    }
}
