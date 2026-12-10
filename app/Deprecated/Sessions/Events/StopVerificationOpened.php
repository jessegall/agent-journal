<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\StopVerificationEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A stop opened its attempt, whose conditions now run on the session's host.
 *
 * @deprecated
 */
final readonly class StopVerificationOpened implements SessionEvent, StopVerificationEvent
{
    public function __construct(public string $attemptId, public string $sessionId) {}
}
