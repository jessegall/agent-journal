<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\DeleteTask;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;

/**
 * Deletes a task with its log.
 *
 * @extends TaskCommand<null>
 */
final readonly class DeleteTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
    ) {}
}
