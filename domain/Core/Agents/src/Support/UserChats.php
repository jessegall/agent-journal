<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Finds the chat in which a user sees what an agent shows or asks, also for an agent that works where only agents
 * write.
 */
final readonly class UserChats implements Contracts\UserChats
{
    public function __construct(
        private InboxesApi $inboxes,
        private MainAgentReader $mainAgents,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownFor(string $actorId, Option $inboxId): Option
    {
        $hasUser = fn (string $chatId): bool => $this->userIn($chatId)->isDefined();
        $ownChat = $inboxId->filter($hasUser);

        if ($ownChat->isDefined()) {
            return $ownChat;
        }

        return $this->mainAgents->originInboxOf($actorId)->filter($hasUser);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function userIn(string $inboxId): Option
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $memberIds = $this->inboxes->findMany($filters)->get($inboxId)?->memberActorIds() ?? [];
        $members = array_map($this->actors->actorOf(...), $memberIds);

        return Option::fromValue(array_find($members, new UserActorType()->includes(...)))
            ->map(static fn (Actor $user): string => $user->actorId());
    }
}
