<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UpdateTask;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Models\Task;

/**
 * Changes a task's title, brief, status or outcome.
 */
final readonly class UpdateTaskCommand extends TaskCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Task::class)]
        public string $taskId,
        public UpdateTaskData $data,
    ) {}
}
