<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\KeptDriverData;
use App\Engine\Options\Option;
use Illuminate\Contracts\Cache\Repository;

/**
 * Remembers in the cache which driver each agent has open between its turns. One that is forgotten ends by itself.
 */
final readonly class KeptDriverStore
{
    /**
     * How long one is remembered, in seconds, which is longer than any stays open.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    public function __construct(private Repository $cache) {}

    /**
     * Remembers the driver as the one the agent has open.
     */
    public function put(string $actorId, KeptDriverData $driver): void
    {
        $this->cache->put(self::keyOf($actorId), $driver->toArray(), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Takes the driver the agent has open, so no other turn connects to it meanwhile.
     *
     * @return Option<KeptDriverData>
     */
    public function take(string $actorId): Option
    {
        return Option::fromValue($this->cache->pull(self::keyOf($actorId)))
            ->map(static fn (array $driver): KeptDriverData => KeptDriverData::from($driver));
    }

    private static function keyOf(string $actorId): string
    {
        return "kept-driver:{$actorId}";
    }
}
