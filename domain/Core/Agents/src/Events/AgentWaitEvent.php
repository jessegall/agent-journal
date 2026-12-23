<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Something that happened to what an agent waits for.
 */
#[PlacedIn(property: 'actorId', type: 'actor')]
interface AgentWaitEvent extends BusMessage
{
    /**
     * The actor that waits.
     */
    public string $actorId { get; }
}
