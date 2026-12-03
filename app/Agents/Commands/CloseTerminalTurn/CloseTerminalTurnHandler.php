<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseTerminalTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\SessionTurn;

final readonly class CloseTerminalTurnHandler implements CommandHandler
{
    /**
     * The terminal turn ends cleanly and the session waits for its next prompt; a turn of another session is left alone.
     */
    public function handle(CloseTerminalTurnCommand $command): void
    {
        $turn = SessionTurn::findOfRequest($command->turnId);

        if ($turn === null || $turn->session_id !== $command->sessionId) {
            return;
        }

        $session = AgentSession::findLockedForUpdate($command->sessionId);
        $turn->exit();
        $session->endTurn(true);
    }
}
