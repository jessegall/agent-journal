<?php

declare(strict_types=1);

namespace App\Agents\Events;

/**
 * An agent's choice of how it may dispatch subagents changed.
 *
 * @deprecated
 */
final readonly class AgentDispatchChanged implements AgentEvent
{
    public function __construct(public string $agentId) {}
}
