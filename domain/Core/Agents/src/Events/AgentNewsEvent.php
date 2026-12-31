<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * An agent is newly shown as taking none of its news, or no longer so.
 */
#[PlacedIn(property: 'actorId', type: 'actor')]
interface AgentNewsEvent extends BusMessage
{
    /**
     * The actor of the agent.
     */
    public string $actorId {
        get;
    }
}
