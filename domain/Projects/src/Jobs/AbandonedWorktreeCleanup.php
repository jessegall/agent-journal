<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Drivers\CleanUp\AgentCleaner;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Has the driver of every agent that is dismissed or deleted clean up after it, once nothing keeps its worktree. The
 * worktree of any other agent stays between its turns, however long it waits.
 */
#[RunEvery(30)]
final class AbandonedWorktreeCleanup implements BusMessage, ShouldQueue
{
    /**
     * Cleans up after each agent nobody comes back to. One whose worktree cannot be read holds up no other.
     */
    public function handle(AgentsApi $agents, AgentCleaner $cleaner): void
    {
        $actorIds = array_values(array_unique(
            ProjectCheckout::query()->agentWorktrees()->notEnded()->textsOf('actor_id'),
        ));

        $shownActorIds = $agents->findMany(AgentFilters::forActors($actorIds)->undismissed(), new ActorIds());

        foreach (array_diff($actorIds, $shownActorIds) as $actorId) {
            rescue(static function () use ($cleaner, $actorId): void {
                if ($cleaner->statusFor($actorId)->isFree()) {
                    $cleaner->cleanUp($actorId);
                }
            });
        }
    }
}
