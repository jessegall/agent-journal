<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTaskLog;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Models\Task;

/**
 * Writes a log line on a task.
 */
final readonly class CreateTaskLogCommand extends TaskCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Task::class)]
        public string $taskId,
        public CreateTaskLogData $data,
    ) {}
}
