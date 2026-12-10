<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Contracts\SessionTurnEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * The driver handed in exactly the prompt the turn was decided with, so every piece of work the turn carries reached
 * the agent.
 *
 * @deprecated
 */
final readonly class SessionTurnPromptAccepted implements SessionEvent, SessionFact, SessionTurnEvent
{
    public function __construct(public string $turnId, public string $sessionId) {}
}
