<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Agents\Enums\DispatchDecision;

/**
 * The owner decided a subagent request for another project: approved or declined.
 */
final readonly class AgentDispatchDecided implements AgentEvent
{
    public function __construct(public string $requestId, public DispatchDecision $decision) {}
}
