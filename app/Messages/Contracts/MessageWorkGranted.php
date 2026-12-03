<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

use App\States\Contracts\Events\Event;
use App\Support\ActorReference;

/**
 * A reader was newly granted the work of a message, alone or beside others: one fact per grant.
 */
interface MessageWorkGranted extends Event
{
    public string $messageId { get; }

    public string $inboxId { get; }

    public ActorReference $reader { get; }
}
