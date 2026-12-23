<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\KeptDriverData;
use App\Engine\Domains\Contracts\ResourceStore;
use App\Engine\Options\Option;
use Illuminate\Contracts\Cache\Repository;

/**
 * Remembers in the cache which driver each agent has open between its turns. One that is forgotten ends by itself.
 */
final readonly class KeptDriverStore implements ResourceStore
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
     * The driver the agent has open, which stays there for its next turn.
     *
     * @param  string  $actorId
     * @return Option<KeptDriverData>
     */
    public function find(string $actorId): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($actorId)))->map(self::driverOf(...));
    }

    /**
     * Takes the driver the agent has open, so no other turn connects to it meanwhile.
     *
     * @param  string  $actorId
     * @return Option<KeptDriverData>
     */
    public function take(string $actorId): Option
    {
        return Option::fromValue($this->cache->pull(self::keyOf($actorId)))->map(self::driverOf(...));
    }

    /**
     * The driver as it was kept.
     *
     * @param  array<string, mixed>  $kept
     * @return KeptDriverData
     */
    private static function driverOf(array $kept): KeptDriverData
    {
        return KeptDriverData::from($kept);
    }

    /**
     * The cache key of the actor's kept driver.
     *
     * @param  string  $actorId
     * @return string
     */
    private static function keyOf(string $actorId): string
    {
        return "kept-driver:{$actorId}";
    }
}
