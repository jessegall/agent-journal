<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\ActorIds;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues the clean-up of each of these agents that is still dismissed or deleted by the time it runs.
 */
final class CleanUpIfAbandoned implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $actorIds  agents that have a worktree
     */
    public function __construct(public readonly array $actorIds) {}

    /**
     * Leaves out the agents that are in the lists.
     */
    public function handle(AgentsApi $agents, Dispatcher $jobs): void
    {
        $shownActorIds = $agents->findMany(AgentFilters::forActors($this->actorIds)->undismissed(), new ActorIds());

        foreach (array_diff($this->actorIds, $shownActorIds) as $actorId) {
            $jobs->dispatch(new CleanUpAbandonedAgent($actorId));
        }
    }
}
