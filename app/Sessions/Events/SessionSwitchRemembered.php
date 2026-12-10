<?php

declare(strict_types=1);

namespace App\Sessions\Events;

/**
 * A session's switch remembered the driver, account, model and effort its successor starts with.
 *
 * @deprecated
 */
final readonly class SessionSwitchRemembered implements SessionEvent
{
    public function __construct(public string $sessionId) {}
}
