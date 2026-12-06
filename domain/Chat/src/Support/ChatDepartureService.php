<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Actors\ActorReference;
use App\Inboxes\Contracts\DepartingInboxSource;
use App\Inboxes\Models\InboxMember;

/**
 * The chats an actor that may no longer take part leaves: every unnamed chat it is attached to, in id order.
 */
final readonly class ChatDepartureService implements DepartingInboxSource
{
    public function inboxesOf(ActorReference $actor): array
    {
        $ids = ChatCatalogue::conversations()->attachedTo($actor)
            ->oldestFirst()->limit(InboxMember::ATTACHED_LIMIT)->pluck('id');

        $inboxIds = array_map(strval(...), $ids->all());

        return array_values($inboxIds);
    }
}
