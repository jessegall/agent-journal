<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\GiveTaskToAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;

/**
 * Gives a task to the child agent that is started for it, which reads of it in its first message.
 *
 * @extends TaskCommand<TaskResource>
 */
#[InternalCommand]
final readonly class GiveTaskToAgentCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        #[Target(Actor::class)]
        public string $childId,
    ) {}
}
