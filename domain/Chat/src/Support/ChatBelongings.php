<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorBelongingsSource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * The chats that belong to each actor, which go to its heir when it leaves.
 */
final readonly class ChatBelongings implements ActorBelongingsSource
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function belongingsOf(array $actorIds): array
    {
        return $this->inboxes->findMany(InboxFilters::ownedBy($actorIds))
            ->countBy(static fn (InboxContract $chat): string => $chat->ownerActorId->getOrElse(''))
            ->map(trans_choice('chat.belongings', ?))
            ->all();
    }
}
