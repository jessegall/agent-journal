<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\SessionEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about a turn of one session: every event of that subject implements it, so a listener typed on it receives
 * them all.
 */
interface SessionTurnEvent extends Event, SessionEntity
{
    public string $sessionId { get; }
}
