<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;
use App\Agents\Events\Concerns\ChangesAgentRestart;
use App\Bus\Results\DefersUntilCommit;

/**
 * The restart is applied: the session works on the new settings from its next turn on.
 */
final readonly class AgentRestartApplied implements AgentRestartEvent
{
    use DefersUntilCommit;

    use ChangesAgentRestart;

    public function __construct(public string $restartId, public string $agentId, public string $sessionId) {}
}
