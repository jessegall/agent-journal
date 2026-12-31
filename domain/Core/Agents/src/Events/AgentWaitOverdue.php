<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent still waits for a process that ended a while ago, as when the word of its end was lost.
 */
final readonly class AgentWaitOverdue implements BusMessage
{
    public function __construct(public string $actorId, public string $processId) {}
}
