<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Domains\Ids;
use App\Events\ActorLeft;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Makes the heir of an actor that left a member of the chats it owned.
 */
final readonly class GiveChatsToHeir
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Adds the heir to every chat of the actor that left.
     */
    public function handle(ActorLeft $left): void
    {
        foreach ($this->inboxes->findMany(InboxFilters::ownedBy([$left->actorId]), new Ids()) as $chatId) {
            $this->inboxes->addMember($chatId, $left->heirId);
        }
    }
}
