<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentStop;
use App\Bus\Contracts\CommandHandler;

final readonly class RecordAgentStoppedHandler implements CommandHandler
{
    public function handle(RecordAgentStoppedCommand $command): void
    {
        $agent = Agent::query()->findOrFail($command->stack->agentId);

        AgentStop::create($command->turnId, $agent, $command->stack->sessionId);
    }
}
