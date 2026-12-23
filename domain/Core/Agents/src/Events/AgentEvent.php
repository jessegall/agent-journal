<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Something happened to an agent.
 */
#[PlacedIn(property: 'actorId', type: 'actor')]
interface AgentEvent extends BusMessage
{
    /**
     * The actor the event is about.
     */
    public string $actorId { get; }

    /**
     * The id of the agent the event is about.
     */
    public string $agentId { get; }

    /**
     * The number the record goes by.
     */
    public int $number { get; }
}
