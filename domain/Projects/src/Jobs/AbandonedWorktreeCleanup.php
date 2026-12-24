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
 * Queues the removal of every worktree in a volume whose agent is dismissed or deleted. The worktree of any other agent
 * stays between its turns, however long it waits.
 */
#[RunEvery(30)]
final class AbandonedWorktreeCleanup implements BusMessage, ShouldQueue
{
    /**
     * Queues a removal for each worktree nobody works in any more.
     */
    public function handle(AgentsApi $agents, Dispatcher $jobs): void
    {
        $checkouts = ProjectCheckout::query()->agentWorktrees()->notEnded()->get();
        $actorIds = $checkouts->toBase()->map(static fn (ProjectCheckout $checkout): string => $checkout->actor_id);
        $filters = AgentFilters::forActors($actorIds->values()->all())->undismissed();
        $shownActorIds = $agents->findMany($filters, new ActorIds());

        foreach ($checkouts->whereNotIn('actor_id', $shownActorIds) as $checkout) {
            $jobs->dispatch(new RemoveAbandonedWorktree($checkout->project_id, $checkout->storage_id));
        }
    }
}
