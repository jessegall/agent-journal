<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;
use App\Agents\Events\Concerns\ChangesAgentRestart;
use App\Bus\Results\DefersUntilCommit;

/**
 * The running turn did not end in time for the restart, so its run was asked to end at once.
 */
final readonly class AgentRunKillRequested implements AgentRestartEvent
{
    use ChangesAgentRestart;
    use DefersUntilCommit;

    public function __construct(public string $restartId, public string $agentId, public string $sessionId) {}
}
