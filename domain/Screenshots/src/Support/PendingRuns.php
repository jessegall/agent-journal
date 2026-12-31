<?php

declare(strict_types=1);

namespace Domain\Screenshots\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Cache\Repository;

/**
 * The one run each agent may have at a time, until its pictures are collected.
 */
final readonly class PendingRuns
{
    private const int KEPT_SECONDS = 600;

    public function __construct(private Repository $cache) {}

    /**
     * Takes the agent's place for the run; false when it has one already.
     *
     * @param  string  $actorId
     * @param  string  $call  what tells this call from another
     * @param  string  $run
     * @return bool
     */
    public function claim(string $actorId, string $call, string $run): bool
    {
        return $this->cache->add(self::keyOf($actorId), "{$call} {$run}", self::KEPT_SECONDS);
    }

    /**
     * The call and the run the agent waits for.
     *
     * @param  string  $actorId
     * @return Option<array{string, string}>
     */
    public function of(string $actorId): Option
    {
        $kept = $this->cache->get(self::keyOf($actorId));

        if (! is_string($kept)) {
            return new None();
        }

        [$call, $run] = explode(' ', $kept, 2);

        return new Some([$call, $run]);
    }

    /**
     * Frees the agent's place.
     */
    public function forget(string $actorId): void
    {
        $this->cache->forget(self::keyOf($actorId));
    }

    /**
     * Where the agent's run is kept.
     */
    private static function keyOf(string $actorId): string
    {
        return "screenshots.pending:{$actorId}";
    }
}
