<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentSession;

final readonly class FailTurnHandler implements CommandHandler
{
    public function handle(FailTurnCommand $command): void
    {
        $session = AgentSession::findLiveOf($command->agentId);

        if ($session === null) {
            return;
        }

        $session->endTurn(false);
    }
}
