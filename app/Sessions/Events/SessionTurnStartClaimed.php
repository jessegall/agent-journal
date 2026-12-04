<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionTurnEvent;

/**
 * A turn's start was claimed, with the credential folder it starts with.
 */
final readonly class SessionTurnStartClaimed implements SessionEvent, SessionTurnEvent
{
    use DefersUntilCommit;

    public function __construct(public string $turnId, public string $sessionId) {}
}
