<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;
use App\Agents\Events\Concerns\ChangesAgentRestart;

/**
 * The restart failed, so the session goes on as it was.
 *
 * @deprecated
 */
final readonly class AgentRestartFailed implements AgentRestartEvent
{
    use ChangesAgentRestart;

    public function __construct(public string $restartId, public string $agentId, public string $sessionId) {}
}
