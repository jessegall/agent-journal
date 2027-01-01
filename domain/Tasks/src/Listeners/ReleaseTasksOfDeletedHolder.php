<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Events\ActorLeft;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;

/**
 * Finds others for the tasks of who is gone. A deleted agent or a user who left keeps none; a cleaned up agent keeps what
 * it began, and the rest goes to the agent above it.
 */
final readonly class ReleaseTasksOfDeletedHolder
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Takes them away from who was deleted.
     */
    public function handle(AgentDeleted|AgentDismissed|ActorLeft $deleted): void
    {
        if ($deleted instanceof ActorLeft) {
            $this->commands->dispatch(new ReleaseTasksCommand($deleted->actorId));

            return;
        }

        foreach ($deleted->parentActorId as $parentActorId) {
            $isUnstartedOnly = $deleted instanceof AgentDismissed;

            $this->commands->dispatch(new ReturnTasksCommand($deleted->actorId, $parentActorId, $isUnstartedOnly));
        }

        if ($deleted instanceof AgentDeleted) {
            $this->commands->dispatch(new ReleaseTasksCommand($deleted->actorId));
        }
    }
}
