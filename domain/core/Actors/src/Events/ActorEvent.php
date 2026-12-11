<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an actor.
 */
interface ActorEvent extends BusMessage
{
    /**
     * The actor the event is about.
     */
    public string $actorId { get; }
}
