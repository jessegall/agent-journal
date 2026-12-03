<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;
use App\Agents\Events\Concerns\ChangesAgentRestart;
use App\Bus\Results\DefersUntilCommit;

/**
 * Another setting changed while a restart was open, and joined it or waits for the next one.
 */
final readonly class AgentRestartWidened implements AgentRestartEvent
{
    use DefersUntilCommit;

    use ChangesAgentRestart;

    public function __construct(public string $restartId, public string $agentId) {}
}
