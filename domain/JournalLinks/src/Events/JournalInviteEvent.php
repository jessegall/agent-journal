<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an invite for another journal.
 */
interface JournalInviteEvent extends BusMessage
{
    /**
     * The id of the invite the event is about.
     */
    public string $inviteId { get; }

    /**
     * The id of the actor who made it.
     */
    public string $actorId { get; }
}
