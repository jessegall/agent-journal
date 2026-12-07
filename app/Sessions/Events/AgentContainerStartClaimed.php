<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionTurnEvent;

/**
 * A turn claimed the start of its bound container.
 */
final readonly class AgentContainerStartClaimed implements SessionEvent, SessionTurnEvent
{
    use DefersUntilCommit;

    public function __construct(public string $turnId, public string $sessionId) {}
}
