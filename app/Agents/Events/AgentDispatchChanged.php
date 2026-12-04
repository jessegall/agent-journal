<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An agent's choice of how it may dispatch subagents changed.
 */
final readonly class AgentDispatchChanged implements AgentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $agentId) {}
}
