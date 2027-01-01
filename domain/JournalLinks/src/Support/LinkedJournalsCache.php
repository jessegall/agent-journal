<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\JournalLinks\Models\Guest;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps whether this journal ever shared a chat with another one, so a journal that never did pays nothing for each
 * message.
 */
#[Scoped]
final readonly class LinkedJournalsCache
{
    /**
     * Counts the new links. An answer is kept under the count it was read at, so one read before a change never counts
     * after it.
     */
    private const string CHANGES_KEY = 'linked-journals:changes';

    /**
     * How long an answer is kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 600;

    public function __construct(private CacheManager $cache) {}

    /**
     * Whether anybody from outside ever took part: there is a link, also one that ended, or a guest.
     */
    public function isAnyLinked(): bool
    {
        $changes = (int) $this->cache->get(self::CHANGES_KEY, 0);

        return $this->cache->remember(
            "linked-journals:{$changes}",
            self::KEPT_SECONDS_LIMIT,
            static fn (): bool => JournalLink::query()->exists() || Guest::query()->exists(),
        );
    }

    /**
     * Forgets the answer after a link was made.
     */
    public function forget(): void
    {
        $this->cache->increment(self::CHANGES_KEY);
    }
}
