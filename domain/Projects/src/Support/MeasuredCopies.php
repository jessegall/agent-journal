<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Options\Some;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Remembers whose copies were measured lately, as measuring reads every file.
 */
final readonly class MeasuredCopies
{
    /**
     * How long, in hours, a size counts.
     */
    private const int KEPT_HOURS = 24;

    /**
     * How long, in hours, a measurement that was queued may take. One that failed is due again after that.
     */
    private const int QUEUED_HOURS = 1;

    public function __construct(private Repository $cache, private Dispatcher $events) {}

    /**
     * Whether the copies of the agent have no size of the last day and nobody measures them.
     */
    public function isDue(string $actorId): bool
    {
        return ! $this->cache->has(self::keyOf($actorId));
    }

    /**
     * Notes that the copies of the agent are being measured.
     */
    public function noteQueued(string $actorId): void
    {
        $this->cache->put(self::keyOf($actorId), true, now()->addHours(self::QUEUED_HOURS));
    }

    /**
     * Keeps how many bytes the copies of the agent take, which counts for a day.
     */
    public function record(string $actorId, int $bytes): void
    {
        $this->cache->put(self::keyOf($actorId), true, now()->addHours(self::KEPT_HOURS));

        $this->events->dispatch(new AgentCopyMeasured($actorId, new Some($bytes)));
    }

    /**
     * The cache key that says the copies of the agent were measured lately.
     */
    private static function keyOf(string $actorId): string
    {
        return "worktrees-measured:{$actorId}";
    }
}
