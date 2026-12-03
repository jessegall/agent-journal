<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Sessions\Events\SessionEvent;

/**
 * A session was asked to leave: it takes no new turn and ends once its last attempt is confirmed gone.
 */
final readonly class SessionDepartureRequested implements SessionEvent
{
    public function __construct(public string $sessionId) {}
}
