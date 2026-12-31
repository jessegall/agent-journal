<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Someone asked the agent to stop, also when it works on no turn now.
 */
final readonly class AgentStopRequested implements BusMessage
{
    public function __construct(public string $actorId) {}
}
