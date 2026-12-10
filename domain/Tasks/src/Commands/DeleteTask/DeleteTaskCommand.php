<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\DeleteTask;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;

/**
 * Deletes a task with its log.
 */
final readonly class DeleteTaskCommand extends TaskCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Task::class)]
        public string $taskId,
    ) {}
}
