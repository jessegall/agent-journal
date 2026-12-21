<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\JoinTasksOfProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Models\Task;

#[Handles(JoinTasksOfProjectCommand::class)]
final readonly class JoinTasksOfProjectHandler extends CommandHandler
{
    /**
     * Moves each task as it is: the folder stays the same, so the work on it goes on.
     */
    public function handle(JoinTasksOfProjectCommand $command): void
    {
        foreach (Task::query()->ofProject($command->projectId)->lowestNumberFirst()->lockForUpdate()->get() as $task) {
            $task->joinProject($command->holdingProjectId);
        }
    }
}
