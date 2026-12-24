<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Domains\Ids;
use App\Events\ActorLeft;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Gives the chats of an actor that left to its heir.
 */
final readonly class GiveChatsToHeir
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Makes the heir the owner of every chat the actor owned.
     */
    public function handle(ActorLeft $left): void
    {
        foreach ($this->inboxes->findMany(InboxFilters::ownedBy([$left->actorId]), new Ids()) as $chatId) {
            $this->inboxes->give($chatId, $left->heirId);
        }
    }
}
