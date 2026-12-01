<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentEffort;

use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentStartChoice;

final readonly class RecordAgentEffortHandler implements CommandHandler
{
    public function handle(RecordAgentEffortCommand $command): void
    {
        $agentRuntime = AgentRuntime::findLockedForSession($command->sessionId);
        $agentRuntime->recordAppliedEffort($command->effort);
        $choice = AgentStartChoice::findFor($command->agentId);
        $choice?->keepRunSettings($choice->model, $command->effort);
    }
}
