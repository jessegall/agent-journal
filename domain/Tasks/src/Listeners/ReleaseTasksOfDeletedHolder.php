<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Events\ActorLeft;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;

/**
 * Returns unstarted tasks when an agent is dismissed and releases the tasks of a user who left.
 */
final readonly class ReleaseTasksOfDeletedHolder
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Takes them away from who was deleted.
     */
    public function handle(AgentDismissed|ActorLeft $deleted): void
    {
        if ($deleted instanceof ActorLeft) {
            $this->commands->dispatch(new ReleaseTasksCommand($deleted->actorId));

            return;
        }

        foreach ($deleted->parentActorId as $parentActorId) {
            $this->commands->dispatch(new ReturnTasksCommand($deleted->actorId, $parentActorId, isUnstartedOnly: true));
        }
    }
}
