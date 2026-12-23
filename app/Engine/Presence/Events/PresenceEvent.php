<?php

declare(strict_types=1);

namespace App\Engine\Presence\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Something that happened to whether an actor is online.
 */
#[PlacedIn(property: 'actorId', type: 'actor')]
interface PresenceEvent extends BusMessage
{
    /**
     * The actor whose presence changed.
     */
    public string $actorId { get; }
}
