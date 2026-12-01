<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentSession;

final readonly class StartTurnHandler implements CommandHandler
{
    public function handle(StartTurnCommand $command): void
    {
        $session = AgentSession::findLiveOf($command->agentId);

        if ($session === null) {
            return;
        }

        $session->startTurn();
    }
}
