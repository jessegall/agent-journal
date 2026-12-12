<?php

declare(strict_types=1);

namespace App\Engine\Presence\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to whether an actor is online.
 */
interface PresenceEvent extends BusMessage
{
    /**
     * The actor whose presence changed.
     */
    public string $actorId { get; }
}
