<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of the start of an agent.
 */
interface AgentStartEvent extends BusMessage
{
    /**
     * The start the event is about.
     */
    public string $startId {
        get;
    }

    /**
     * The actor whose agent starts.
     */
    public string $actorId {
        get;
    }

    /**
     * The inbox the agent starts for.
     */
    public string $inboxId {
        get;
    }
}
