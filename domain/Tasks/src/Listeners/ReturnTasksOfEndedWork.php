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
     * Looks at the agents that got their work in the inbox and have a task to do.
     */
    public function handle(InboxArchived|InboxDeleted|InboxMemberRemoved $closed): void
    {
        $workerIds = $this->agents->findMany(AgentFilters::givenWorkIn($closed->inboxId))->pluck('actorId')->all();

        if ($workerIds === []) {
            return;
        }

        $holderIds = Task::query()->notEnded()->whereIn('holder_actor_id', $workerIds)->holderIds()
            ->toBase()
            ->pluck('holder_actor_id')
            ->values()
            ->all();

        if ($holderIds === []) {
            return;
        }

        foreach ($this->agents->findMany(AgentFilters::forActors($holderIds), $this->closedWork) as $holderId) {
            foreach ($this->agents->findMany(AgentFilters::parentOf($holderId)) as $parent) {
                $this->commands->dispatch(new ReturnTasksCommand($holderId, $parent->actorId));
            }
        }
    }
}
