<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\SessionTurnEvent;

/**
 * A turn's start was claimed, with the credential folder it starts with.
 *
 * @deprecated
 */
final readonly class SessionTurnStartClaimed implements SessionEvent, SessionTurnEvent
{
    public function __construct(public string $turnId, public string $sessionId) {}
}
