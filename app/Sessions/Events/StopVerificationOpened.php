<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\StopVerificationEvent;

/**
 * A stop opened its attempt, whose conditions now run on the session's host.
 *
 * @deprecated
 */
final readonly class StopVerificationOpened implements SessionEvent, StopVerificationEvent
{
    public function __construct(public string $attemptId, public string $sessionId) {}
}
