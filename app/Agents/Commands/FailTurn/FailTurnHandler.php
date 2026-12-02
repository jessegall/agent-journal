<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentSession;
use App\Models\Sessions\SessionTurn;
use App\Sessions\Enums\SessionTurnStatus;

final readonly class FailTurnHandler implements CommandHandler
{
    public function handle(FailTurnCommand $command): void
    {
        $turn = SessionTurn::findOfRequest($command->turnId);

        if ($turn === null || $turn->status !== SessionTurnStatus::Reserved) {
            return;
        }

        $turn->fail();
        AgentSession::endTurnOf($turn->session_id, false);
    }
}
