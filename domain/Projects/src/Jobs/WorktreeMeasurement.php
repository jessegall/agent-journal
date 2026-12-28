<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Options\Some;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\StorageContentsReader;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;

/**
 * Measures once a day how much room the worktrees of each agent in volumes take, a few agents at a time, as that reads
 * every file.
 */
#[RunEvery(10)]
final class WorktreeMeasurement implements BusMessage, ShouldQueue
{
    /**
     * How many agents one round takes.
     */
    private const int LIMIT = 5;

    /**
     * How long a size counts.
     */
    private const int HOURS = 24;

    public int $tries = 1;

    /**
     * Measures the worktrees of the agents whose turn it is. One that cannot be read holds up no other.
     */
    public function handle(StorageContentsReader $reader, Repository $cache, Dispatcher $events): void
    {
        $worktrees = ProjectCheckout::query()->agentWorktrees()->notEnded();

        $dueActorIds = new Collection($worktrees->clone()->textsOf('actor_id'))
            ->unique()
            ->reject(static fn (string $actorId): bool => $cache->has(self::keyOf($actorId)))
            ->take(self::LIMIT);

        $checkoutsByActor = $worktrees->whereIn('actor_id', $dueActorIds->values()->all())
            ->get()
            ->load('storage')
            ->toBase()
            ->groupBy('actor_id');

        foreach ($checkoutsByActor as $actorId => $checkouts) {
            $cache->put(self::keyOf($actorId), true, now()->addHours(self::HOURS));

            rescue(static fn () => $events->dispatch(self::measuredCopyOf($actorId, $checkouts, $reader)));
        }
    }

    /**
     * The size of the worktrees of the agent as an event.
     *
     * @param  string  $actorId
     * @param  Collection<int, ProjectCheckout>  $checkouts
     * @param  StorageContentsReader  $reader
     * @return AgentCopyMeasured
     */
    private static function measuredCopyOf(
        string $actorId,
        Collection $checkouts,
        StorageContentsReader $reader,
    ): AgentCopyMeasured {
        return new AgentCopyMeasured($actorId, new Some(self::sizeOf($checkouts, $reader)));
    }

    /**
     * How many bytes the worktrees take together.
     *
     * @param  Collection<int, ProjectCheckout>  $checkouts
     * @param  StorageContentsReader  $reader
     * @return int
     */
    private static function sizeOf(Collection $checkouts, StorageContentsReader $reader): int
    {
        return (int) $checkouts->sum(
            static fn (ProjectCheckout $checkout): int => $reader->worktreeSizeOf($checkout->storage->asResource()),
        );
    }

    /**
     * The cache key that says the worktrees of the agent were measured lately.
     */
    private static function keyOf(string $actorId): string
    {
        return "worktrees-measured:{$actorId}";
    }
}
