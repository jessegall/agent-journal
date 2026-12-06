<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\SessionEntity;
use App\States\Contracts\Events\Event;

/**
 * A change to a agent session: every event of it implements this, so a listener typed on it receives them all.
 */
interface AgentSessionEvent extends SessionEntity, SessionFact
{
    public string $sessionId { get; }
}
