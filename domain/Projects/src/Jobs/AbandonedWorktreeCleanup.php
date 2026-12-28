<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Finds every agent that is dismissed or deleted and still has a worktree, and queues the clean-up of each. The
 * worktree of any other agent stays between its turns, however long it waits.
 */
#[RunEvery(30)]
final class AbandonedWorktreeCleanup implements BusMessage, ShouldQueue
{
    /**
     * Queues a job for each agent nobody comes back to.
     */
    public function handle(AgentsApi $agents, Dispatcher $jobs): void
    {
        $actorIds = array_values(array_unique(
            ProjectCheckout::query()->agentWorktrees()->notEnded()->textsOf('actor_id'),
        ));

        $shownActorIds = $agents->findMany(AgentFilters::forActors($actorIds)->undismissed(), new ActorIds());

        foreach (array_diff($actorIds, $shownActorIds) as $actorId) {
            $jobs->dispatch(new CleanUpAbandonedAgent($actorId));
        }
    }
}
