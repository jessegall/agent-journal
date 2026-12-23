<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Something that can change what an agent waits for, also in a record of a domain outside the agents, such as a question.
 */
#[PlacedIn(property: 'actorId', type: 'actor')]
interface AgentWaitChangeEvent extends BusMessage
{
    /**
     * The actor that waits.
     */
    public string $actorId { get; }
}
