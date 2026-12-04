<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionTurnEvent;

/**
 * A turn reserved the start of its container under the digest of what it starts.
 */
final readonly class SessionTurnContainerReserved implements SessionEvent, SessionTurnEvent
{
    use DefersUntilCommit;

    public function __construct(public string $turnId, public string $sessionId) {}
}
