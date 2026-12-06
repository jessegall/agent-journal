<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\AgentProjectAssignment;
use App\Agents\Models\AgentRestart;
use App\Bus\Contracts\CommandHandler;

final readonly class FailAgentRestartHandler implements CommandHandler
{
    public function __construct(private AgentProjectAssignment $assignment) {}

    public function handle(FailAgentRestartCommand $command): void
    {
        $restart = AgentRestart::findLockedForSettlement($command->restartId);

        if ($restart->stage->isOpen()) {
            $change = $restart->project_change;
            $restored = $change !== null && $this->assignment->restore($restart->agent_id, $change);
            $restart->fail($command->reason, $restored);
        }
    }
}
