<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Actors\ActorReference;
use App\Inboxes\Contracts\DepartingInboxes;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;

/**
 * The chats an actor that may no longer take part leaves: every unnamed chat it is attached to, in id order.
 */
final readonly class ChatDepartureService implements DepartingInboxes
{
    public function inboxesOf(ActorReference $actor): array
    {
        $ids = Inbox::query()->unnamed()->attachedTo($actor)->oldestFirst()->limit(InboxMember::ATTACHED_LIMIT)->pluck('id');

        return array_values(array_map(strval(...), $ids->all()));
    }
}
