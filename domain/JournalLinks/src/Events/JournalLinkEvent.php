<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a chat shared with another journal.
 */
interface JournalLinkEvent extends BusMessage
{
    /**
     * The id of the link the event is about.
     */
    public string $linkId { get; }

    /**
     * The id of the actor who shared the chat here.
     */
    public string $actorId { get; }
}
