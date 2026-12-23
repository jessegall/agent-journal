<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use Domain\Automation\Models\Automation;
use Illuminate\Cache\CacheManager;

/**
 * Keeps whether any automation waits for words, so a message nobody waits for costs no job.
 */
final readonly class SaidWordsCache
{
    /**
     * Counts the changes of automations. An answer is kept under the count it was read at, so one read before a change
     * never counts after it.
     */
    private const string CHANGES_KEY = 'automations-waiting-for-words:changes';

    /**
     * How long an answer is kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 600;

    public function __construct(private CacheManager $cache) {}

    /**
     * Whether an automation waits for words, in any record.
     */
    public function isAnyWaiting(): bool
    {
        $changes = (int) $this->cache->get(self::CHANGES_KEY, 0);

        return $this->cache->remember(
            "automations-waiting-for-words:{$changes}",
            self::KEPT_SECONDS_LIMIT,
            static fn (): bool => Automation::query()->waitingForAnyWords()->exists(),
        );
    }

    /**
     * Forgets the answer after an automation changed.
     */
    public function forget(): void
    {
        $this->cache->increment(self::CHANGES_KEY);
    }
}
