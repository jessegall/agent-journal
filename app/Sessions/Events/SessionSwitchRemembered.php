<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A session's switch remembered the driver, account, model and effort its successor starts with.
 */
final readonly class SessionSwitchRemembered implements SessionEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sessionId) {}
}
