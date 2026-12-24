<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Models\JournalLink;

/**
 * A shared chat is left by the user it is for.
 */
final readonly class JournalLinkPolicy
{
    public function __construct(private InboxesApi $inboxes, private UserReader $users) {}

    /**
     * Whether the actor may let agents work in the chat of the link: the user it is for, never an agent.
     */
    public function update(Actor $actor, JournalLink $link): bool
    {
        return $this->users->among([$actor->actorId()]) !== [] && $this->delete($actor, $link);
    }

    /**
     * Whether the actor may stop sharing the chat of the link.
     */
    public function delete(Actor $actor, JournalLink $link): bool
    {
        $owned = InboxFilters::ownedBy([$actor->actorId()]);

        return $link->inbox_id
            ->flatMap(fn (string $inboxId) => $this->inboxes->findFirst($owned->only($inboxId)))
            ->isDefined();
    }
}
