<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;
use App\Agents\Events\Concerns\ChangesAgentRestart;

/**
 * The restart is applied: the session works on the new settings from its next turn on.
 *
 * @deprecated
 */
final readonly class AgentRestartApplied implements AgentRestartEvent
{
    use ChangesAgentRestart;

    public function __construct(public string $restartId, public string $agentId, public string $sessionId) {}
}
