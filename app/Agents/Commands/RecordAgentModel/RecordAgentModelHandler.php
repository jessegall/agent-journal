<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentModel;

use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentStartChoice;

final readonly class RecordAgentModelHandler implements CommandHandler
{
    public function handle(RecordAgentModelCommand $command): void
    {
        $agentRuntime = AgentRuntime::findLockedForSession($command->sessionId);
        $agentRuntime->recordAppliedModel($command->model);
        $choice = AgentStartChoice::findFor($command->agentId);
        $choice?->keepRunSettings($command->model, $choice->effort);
    }
}
