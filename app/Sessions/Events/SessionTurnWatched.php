<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\SessionTurnEvent;

/**
 * A turn's process was seen still running.
 *
 * @deprecated
 */
final readonly class SessionTurnWatched implements SessionEvent, SessionTurnEvent
{
    public function __construct(public string $turnId, public string $sessionId) {}
}
