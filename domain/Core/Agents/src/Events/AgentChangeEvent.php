<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * An agent itself changed: what it is called, what it runs on, where it works, or that it is gone.
 */
#[PlacedIn(property: 'actorId', type: 'actor')]
interface AgentChangeEvent extends BusMessage
{
    /**
     * The actor of the agent.
     */
    public string $actorId {
        get;
    }
}
