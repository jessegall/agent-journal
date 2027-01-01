<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\UserActorType;
use App\Engine\Domains\ActorIds;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Finds the chat in which a user sees what an agent shows or asks, also for an agent that works where only agents
 * write.
 */
#[Scoped]
final readonly class UserChats implements Contracts\UserChats
{
    public function __construct(
        private InboxesApi $inboxes,
        private MainAgentReader $mainAgents,
        private UserActorType $users,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownFor(string $actorId, Option $inboxId): Option
    {
        $ownChat = $inboxId->filter($this->hasUser(...));

        if ($ownChat->isDefined()) {
            return $ownChat;
        }

        $origins = $this->mainAgents->originInboxesOf($actorId);

        return Option::fromValue(array_find($origins, $this->hasUser(...)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function userIn(string $inboxId, Option $members = new None()): Option
    {
        $memberIds = $members->getOrCall(fn (): array => $this->membersIn($inboxId));

        return $this->users->firstAmong($memberIds);
    }

    /**
     * The actors who take part in the inbox.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function membersIn(string $inboxId): array
    {
        $filters = InboxMemberFilters::inInbox($inboxId);

        return $this->inboxes->findMembers($filters, new ActorIds());
    }

    /**
     * Whether a user takes part in the inbox.
     */
    private function hasUser(string $inboxId): bool
    {
        return $this->userIn($inboxId)->isDefined();
    }
}
