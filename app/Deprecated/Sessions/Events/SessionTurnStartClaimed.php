<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionTurnEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A turn's start was claimed, with the credential folder it starts with.
 *
 * @deprecated
 */
final readonly class SessionTurnStartClaimed implements SessionEvent, SessionTurnEvent
{
    public function __construct(public string $turnId, public string $sessionId) {}
}
