<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\JournalLinks\Models\GuestLink;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Singleton;

/**
 * Keeps which chats have a guest link, so a message in any other chat asks the database nothing for it.
 */
#[Singleton]
final readonly class GuestChatCache
{
    /**
     * Counts the links that came and went. The chats are kept under the count they were read at, so a list read before a
     * change never counts after it.
     */
    private const string CHANGES_KEY = 'guest-chats:changes';

    /**
     * How long the chats are kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 300;

    public function __construct(private CacheManager $cache) {}

    /**
     * Whether the chat has a guest link that did not end. A link the guest program ended can still be in the list, so for
     * a chat in it the database says so.
     */
    public function hasGuestLink(string $inboxId): bool
    {
        return in_array($inboxId, $this->inboxIds(), true)
            && GuestLink::query()->forInbox($inboxId)->notEnded()->exists();
    }

    /**
     * Has the chats read again, after a link came or went.
     */
    public function forget(): void
    {
        $this->cache->memo()->increment(self::CHANGES_KEY);
    }

    /**
     * The chats with a guest link.
     *
     * @return list<string>
     */
    private function inboxIds(): array
    {
        $cache = $this->cache->memo();
        $changes = (int) $cache->get(self::CHANGES_KEY, fn (): int => $this->initializeChanges());

        return $cache->remember(
            "guest-chats:{$changes}",
            self::KEPT_SECONDS_LIMIT,
            static fn (): array => GuestLink::query()->notEnded()->limit(GuestPlaces::IN_JOURNAL_LIMIT)
                ->pluck('inbox_id')->unique()->values()->all(),
        );
    }

    /**
     * Keeps the initial count without overwriting a link change that arrived at the same time.
     */
    private function initializeChanges(): int
    {
        return (int) $this->cache->memo()->increment(self::CHANGES_KEY, 0);
    }
}
