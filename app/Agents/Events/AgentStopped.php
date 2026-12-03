<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An agent stopped after a turn and was left with no more work: its parent at the time, if any, is told once.
 */
final readonly class AgentStopped implements AgentEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $agentId,
        public string|null $parentAgentId,
        public string $sessionId,
        public string $stopId,
    ) {}
}
