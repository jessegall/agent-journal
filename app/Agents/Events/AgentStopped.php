<?php

declare(strict_types=1);

namespace App\Agents\Events;

/**
 * An agent stopped after a turn and was left with no more work: its parent at the time, if any, is told once.
 *
 * @deprecated
 */
final readonly class AgentStopped implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string|null $parentAgentId,
        public string $sessionId,
        public string $stopId,
    ) {}
}
