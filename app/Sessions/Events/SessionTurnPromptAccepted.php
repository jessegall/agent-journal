<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionFact;
use App\Sessions\Contracts\SessionTurnEvent;

/**
 * The driver handed in exactly the prompt the turn was decided with, so every piece of work the turn carries reached
 * the agent.
 */
final readonly class SessionTurnPromptAccepted implements SessionEvent, SessionFact, SessionTurnEvent
{
    use DefersUntilCommit;

    public function __construct(public string $turnId, public string $sessionId) {}
}
