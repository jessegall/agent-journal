<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\Option;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Goes over the agents with a worktree, a page at a time, for any dismissed or deleted agent whose clean-up did not
 * finish. The worktree of any other agent stays between its turns, however long it waits.
 */
#[RunEvery(30)]
#[Queue('long'), Connection('long')]
final class AbandonedWorktreeCleanup implements BusMessage, ShouldQueue
{
    /**
     * How many agents one round looks at.
     */
    private const int LIMIT = 100;

    /**
     * Where the last agent of a full page is kept, for the next round to go on after it.
     */
    private const string CURSOR = 'projects.abandoned-worktrees-after';

    /**
     * Queues the check of the next page of agents.
     */
    public function handle(Repository $cache, Dispatcher $jobs): void
    {
        $worktrees = ProjectCheckout::query()->agentWorktrees()->notEnded()->orderBy('actor_id');

        foreach (Option::fromValue($cache->get(self::CURSOR)) as $after) {
            $worktrees->actorsAfter($after);
        }

        $actorIds = $worktrees->distinct()->limit(self::LIMIT)->textsOf('actor_id');

        if (count($actorIds) < self::LIMIT) {
            $cache->forget(self::CURSOR);
        } else {
            $cache->forever(self::CURSOR, end($actorIds));
        }

        if ($actorIds !== []) {
            $jobs->dispatch(new CleanUpIfAbandoned($actorIds));
        }
    }
}
