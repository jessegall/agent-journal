<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;
use App\Agents\Events\Concerns\ChangesAgentRestart;
use App\Bus\Results\DefersUntilCommit;
use Carbon\CarbonImmutable;

/**
 * A setting of a running agent changed, so its session is asked to restart: the turn it runs, if any, is given until
 * the kill time to end by itself.
 */
final readonly class AgentRestartRequested implements AgentRestartEvent
{
    use ChangesAgentRestart;
    use DefersUntilCommit;

    public function __construct(
        public string $restartId,
        public string $agentId,
        public string $sessionId,
        public string|null $turnId,
        public CarbonImmutable $killDueAt,
    ) {}
}
