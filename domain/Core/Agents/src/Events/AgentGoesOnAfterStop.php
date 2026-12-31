<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent that stopped with another may go on, as that one does.
 */
final readonly class AgentGoesOnAfterStop implements BusMessage
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  list<string>  $endedProcessNames  its processes that ended since it stopped
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public array $endedProcessNames,
    ) {}
}
