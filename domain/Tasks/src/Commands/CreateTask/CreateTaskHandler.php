<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;

/**
 * Files the task for its actor in the project the command names.
 */
final readonly class CreateTaskHandler extends TaskCommandHandler
{
    public function handle(CreateTaskCommand $command): string
    {
        $creator = $command->dispatchedBy();

        return Task::create(
            $command->title,
            $command->brief,
            $creator,
            $command->owner(),
        )->getKey();
    }
}
