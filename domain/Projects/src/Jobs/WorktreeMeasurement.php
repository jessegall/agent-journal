<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\MeasuredCopies;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Has the worktrees of each agent in volumes measured once a day, a few agents at a time.
 */
#[RunEvery(10)]
final class WorktreeMeasurement implements BusMessage, ShouldQueue
{
    /**
     * How many agents one round takes.
     */
    private const int LIMIT = 5;

    /**
     * How many due checkouts one round reads, as one agent can have several.
     */
    private const int CHECKOUT_LIMIT = 50;

    public int $tries = 1;

    /**
     * Queues a job for each agent whose turn it is.
     */
    public function handle(MeasuredCopies $measured, Dispatcher $jobs): void
    {
        $due = ProjectCheckout::query()->agentWorktrees()->notEnded()->dueForMeasurement();
        $actorIds = array_unique($due->limit(self::CHECKOUT_LIMIT)->textsOf('actor_id'));

        foreach (array_slice($actorIds, 0, self::LIMIT) as $actorId) {
            $measured->noteQueued($actorId);

            $jobs->dispatch(new MeasureAgentCopy($actorId));
        }
    }
}
