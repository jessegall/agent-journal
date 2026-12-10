<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionTurnEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A turn's process was seen still running.
 *
 * @deprecated
 */
final readonly class SessionTurnWatched implements SessionEvent, SessionTurnEvent
{
    public function __construct(public string $turnId, public string $sessionId) {}
}
