<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Inboxes\InboxEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about who is attached to an inbox: every event of that subject implements it, so a listener typed on it receives
 * them all.
 */
interface InboxEvent extends Event, InboxEntity
{
    public string $inboxId { get; }
}
