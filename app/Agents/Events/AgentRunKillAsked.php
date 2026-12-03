<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;

/**
 * The running turn did not end in time for the restart, so its run was asked to end at once.
 */
final readonly class AgentRunKillAsked implements AgentRestartEvent
{
    public function __construct(public string $restartId, public string $agentId, public string $sessionId) {}
}
