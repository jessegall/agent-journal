<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

use App\Actors\ActorReference;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;

/**
 * The inboxes the current actor reaches by their members, and what it may see and do in one of them; it never opens
 * an inbox.
 */
interface InboxRepository
{
    /**
     * The inbox the member set's address names, only while the current actor is attached to it; none otherwise.
     */
    public function addressedTo(InboxMemberGroup $members): Inbox|null;

    /**
     * The oldest inbox whose current members are exactly these, locked for update; none when no inbox has them.
     */
    public function oldestWithExactly(InboxMemberGroup $members): Inbox|null;

    /**
     * The members attached now to an inbox the current actor is attached to.
     *
     * @return list<ActorReference>
     *
     * @throws InboxUnavailable
     */
    public function membersOf(string $inboxId): array;

    /**
     * Refuses a current actor that is not attached to the inbox or may not manage inbox members.
     *
     * @throws InboxUnavailable
     */
    public function assertCanEdit(string $inboxId): void;
}
