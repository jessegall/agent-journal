<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use Domain\Automation\Models\Automation;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps which agent events some automation waits for, so that a tool call reads no automation.
 */
#[Scoped]
final readonly class WaitingMomentsCache
{
    /**
     * Counts the changes of automations. An answer is kept under the count it was read at.
     */
    private const string CHANGES_KEY = 'automations-waiting-for-moments:changes';

    /**
     * How long an answer is kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 600;

    public function __construct(private CacheManager $cache) {}

    /**
     * The keys among these that an automation waits for, in any record.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public function waitingAmong(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $changes = (int) $this->cache->get(self::CHANGES_KEY, 0);

        $waiting = $this->cache->remember(
            "automations-waiting-for-moments:{$changes}",
            self::KEPT_SECONDS_LIMIT,
            static fn (): array => Automation::query()->waitingForAnyEvent()->toBase()->distinct()
                ->pluck('event_key')->all(),
        );

        return array_values(array_intersect($keys, $waiting));
    }

    /**
     * Forgets the answer after an automation changed.
     */
    public function forget(): void
    {
        $this->cache->increment(self::CHANGES_KEY);
    }
}
