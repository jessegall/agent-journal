<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Lock;

/**
 * Keeps which users are in a chat while an agent works in it, so its many small updates do not each read the members. An
 * agent is left out: it has no page that could show an update.
 */
final readonly class ChatMemberCache
{
    /**
     * How long the members are kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 300;

    /**
     * How long one read of the members may hold the lock, in seconds.
     */
    private const int LOCK_SECONDS_LIMIT = 2;

    /**
     * How long another waits for the lock, in seconds, which is longer than anyone holds it.
     */
    private const int WAIT_SECONDS_LIMIT = 5;

    public function __construct(
        private CacheManager $cache,
        private InboxesApi $inboxes,
        private UserReader $users,
    ) {}

    /**
     * The ids of the users in the chat; none when the chat is gone.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function idsOf(string $inboxId): array
    {
        return Option::fromValue($this->cache->get(self::keyOf($inboxId)))
            ->getOrCall(fn (): array => $this->readMembers($inboxId));
    }

    /**
     * Forgets the members, after a change of them or once the agent is done. It waits for a read that goes on, so one from
     * before the change is not kept after it.
     */
    public function forget(string $inboxId): void
    {
        $this->lockOf($inboxId)->block(self::WAIT_SECONDS_LIMIT, fn () => $this->cache->forget(self::keyOf($inboxId)));
    }

    /**
     * Reads the members and keeps them, while no one forgets them.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function readMembers(string $inboxId): array
    {
        return $this->lockOf($inboxId)->block(self::WAIT_SECONDS_LIMIT, fn (): array => $this->keepMembers($inboxId));
    }

    /**
     * Reads the members and keeps them.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function keepMembers(string $inboxId): array
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
        $users = $this->users->among($memberIds);
        $userIds = array_map(static fn (Actor $user): string => $user->actorId(), $users);

        $this->cache->put(self::keyOf($inboxId), $userIds, self::KEPT_SECONDS_LIMIT);

        return $userIds;
    }

    /**
     * The lock one holds while it reads or forgets the members of a chat.
     */
    private function lockOf(string $inboxId): Lock
    {
        return $this->cache->lock(self::keyOf($inboxId).':lock', self::LOCK_SECONDS_LIMIT);
    }

    /**
     * The cache key of the members of a chat.
     */
    private static function keyOf(string $inboxId): string
    {
        return "chat-members:{$inboxId}";
    }
}
