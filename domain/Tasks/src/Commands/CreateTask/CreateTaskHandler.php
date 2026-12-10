<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;

/**
 * Files the task for its actor in the project the command names.
 *
 * @deprecated
 */
final readonly class CreateTaskHandler extends TaskCommandHandler
{
    public function handle(CreateTaskCommand $command): Task
    {
        $creator = $command->actor();

        return Task::create(
            $command->title,
            $command->brief,
            $creator,
            $command->owner(),
        );
    }
}
