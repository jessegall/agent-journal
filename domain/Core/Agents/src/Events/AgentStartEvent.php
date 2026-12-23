<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An event of the start of an agent.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
#[PlacedIn(property: 'actorId', type: 'actor')]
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
