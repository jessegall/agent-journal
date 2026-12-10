<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\Sessions\Contracts\SessionFact;

/**
 * A change to a agent session: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface AgentSessionEvent extends SessionFact
{
    public string $sessionId { get; }
}
