<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Dto\ChatHost;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\ChatHostFinder;
use Illuminate\Container\Attributes\Scoped;

/**
 * A shared chat is left by the user it is for.
 */
#[Scoped]
final readonly class JournalLinkPolicy
{
    public function __construct(
        private InboxesApi $inboxes,
        private UserReader $users,
        private ChatHostFinder $hosts,
    ) {}

    /**
     * Whether the actor may leave the chat of the link: the user it is for, or an agent that works for them.
     */
    public function leave(Actor $actor, JournalLink $link): bool
    {
        return $this->hosts->of($actor->actorId())
            ->filter(fn (ChatHost $host): bool => $this->delete($host->owner, $link))
            ->isDefined();
    }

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
        $filters = InboxFilters::ownedBy([$actor->actorId()]);

        return $link->inbox_id
            ->flatMap(fn (string $inboxId) => $this->inboxes->findFirst($filters->only($inboxId)))
            ->isDefined();
    }
}
