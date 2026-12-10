<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about a turn of one session: every event of that subject implements it, so a listener typed on it receives
 * them all.
 *
 * @deprecated
 */
interface SessionTurnEvent extends Event
{
    public string $sessionId { get; }
}
