<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

use App\Actors\ActorReference;
use App\States\Contracts\Events\Event;

/**
 * A reader was newly granted the work of a message, alone or beside others: one fact per grant.
 *
 * @deprecated
 */
interface MessageWorkGranted extends Event
{
    public string $messageId { get; }

    public string $inboxId { get; }

    public ActorReference $reader { get; }
}
