<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Events\UserDeleted;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;

/**
 * Finds others for the tasks of a deleted agent or user: the unfinished ones of a subagent go to the agent above it, and
 * all others wait for a user to give them to somebody.
 */
final readonly class ReleaseTasksOfDeletedHolder
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Takes them away from who was deleted.
     */
    public function handle(AgentDeleted|UserDeleted $deleted): void
    {
        if ($deleted instanceof UserDeleted) {
            $this->commands->dispatch(new ReleaseTasksCommand($deleted->userId));

            return;
        }

        foreach ($deleted->parentActorId as $parentActorId) {
            $this->commands->dispatch(new ReturnTasksCommand($deleted->actorId, $parentActorId));
        }

        $this->commands->dispatch(new ReleaseTasksCommand($deleted->actorId));
    }
}
