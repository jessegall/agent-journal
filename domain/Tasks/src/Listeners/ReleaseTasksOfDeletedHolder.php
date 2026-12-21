<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Events\UserDeleted;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;

/**
 * Leaves the tasks of a deleted agent or user to whoever a user gives them to.
 */
final readonly class ReleaseTasksOfDeletedHolder
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Takes them away from who was deleted.
     */
    public function handle(AgentDeleted|UserDeleted $deleted): void
    {
        $actorId = $deleted instanceof AgentDeleted ? $deleted->actorId : $deleted->userId;

        $this->commands->dispatch(new ReleaseTasksCommand($actorId));
    }
}
