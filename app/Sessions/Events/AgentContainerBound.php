<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionTurnEvent;

/**
 * A reserved turn was bound to the container made for it.
 */
final readonly class AgentContainerBound implements SessionEvent, SessionTurnEvent
{
    use DefersUntilCommit;

    public function __construct(public string $turnId, public string $sessionId) {}
}
