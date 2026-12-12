<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to what an agent waits for.
 */
interface AgentWaitEvent extends BusMessage
{
    /**
     * The actor that waits.
     */
    public string $actorId { get; }
}
