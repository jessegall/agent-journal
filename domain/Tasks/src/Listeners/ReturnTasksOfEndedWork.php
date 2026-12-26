<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\ClosedWorkActorIds;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;
use Domain\Tasks\Models\Task;

/**
 * Gives the unfinished tasks of a child agent back to its parent once the inbox of its work is closed.
 */
final readonly class ReturnTasksOfEndedWork
{
    public function __construct(
        private AgentsApi $agents,
        private ClosedWorkActorIds $closedWork,
        private CommandBus $commands,
    ) {}

    /**
     * Looks at each agent that has a task to do, as a deleted inbox no longer says whose it was.
     */
    public function handle(InboxArchived|InboxDeleted|InboxMemberRemoved $closed): void
    {
        $holderIds = Task::query()->notEnded()->holderIds()->toBase()->pluck('holder_actor_id')->values()->all();
        $filters = AgentFilters::forActors($holderIds);

        foreach ($this->agents->findMany($filters, $this->closedWork) as $holderId) {
            foreach ($this->agents->findMany(AgentFilters::parentOf($holderId)) as $parent) {
                $this->commands->dispatch(new ReturnTasksCommand($holderId, $parent->actorId));
            }
        }
    }
}
