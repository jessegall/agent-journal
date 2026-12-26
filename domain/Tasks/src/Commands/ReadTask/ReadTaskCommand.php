<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReadTask;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;

/**
 * Reads a task whole for the actor: its fields with everything written about it.
 *
 * @extends TaskCommand<array<string, mixed>>
 */
#[Atomic]
final readonly class ReadTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
    ) {}
}
