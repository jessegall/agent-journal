<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\ActorIds;
use Domain\Chat\Dto\ChatMembers;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps a chat's members and which of them are users while an agent works in it.
 */
#[Scoped]
final readonly class ChatMemberCache
{
    /**
     * How long the members are kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 300;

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
        return $this->membersOf($inboxId)->users;
    }

    /**
     * The chat's member and viewer ids, kept while its agent works.
     *
     * @param  string  $inboxId
     * @return ChatMembers
     */
    public function membersOf(string $inboxId): ChatMembers
    {
        $version = (int) $this->cache->get(self::versionKeyOf($inboxId), 0);

        // The list goes with its version, so one read of it is enough for a request or a batch of hooks.
        $actors = $this->cache->memo()->remember(
            "chat-members-and-users:{$inboxId}:{$version}",
            self::KEPT_SECONDS_LIMIT,
            fn (): array => get_object_vars($this->currentMembersOf($inboxId)),
        );

        return new ChatMembers(...$actors);
    }

    /**
     * Forgets the members, after a change of them or once the agent is done. What a read from before the change still
     * keeps goes under the version before, which nobody reads any more.
     */
    public function forget(string $inboxId): void
    {
        $this->cache->increment(self::versionKeyOf($inboxId));
    }

    /**
     * Reads the chat's current members and viewer ids without keeping them after a run ends.
     *
     * @param  string  $inboxId
     * @return ChatMembers
     */
    public function currentMembersOf(string $inboxId): ChatMembers
    {
        $actors = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
        $users = $this->users->among($actors);

        return new ChatMembers($actors, array_map(static fn (Actor $user): string => $user->actorId(), $users));
    }

    /**
     * The cache key of how often the members of a chat were forgotten.
     */
    private static function versionKeyOf(string $inboxId): string
    {
        return "chat-members:{$inboxId}:version";
    }
}
