<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorBelongingsSource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxOwnerCounts;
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
        if ($actorIds === []) {
            return [];
        }

        $filters = InboxFilters::ownedBy($actorIds);

        return $this->inboxes->findMany($filters, new InboxOwnerCounts())->map(trans_choice('chat.belongings', ?))->all();
    }
}
