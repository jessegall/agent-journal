<?php

declare(strict_types=1);

namespace App\Sessions\Contracts\Work;

use App\States\Contracts\Events\Event;

/**
 * A change to what an agent focuses on: every event of it implements this, so a listener typed on it receives them all.
 */
interface AgentFocusEvent extends Event
{
    public string $agentId { get; }

    public string $focusedType { get; }

    public string $focusedId { get; }
}
