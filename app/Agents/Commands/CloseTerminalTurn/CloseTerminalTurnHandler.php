<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseTerminalTurn;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;

final readonly class CloseTerminalTurnHandler implements CommandHandler
{
    /**
     * The terminal turn ends cleanly and the session waits for its next prompt; a turn of another session is left alone.
     */
    public function handle(CloseTerminalTurnCommand $command): void
    {
        $turn = SessionTurn::findOfRequestIn($command->turnId, $command->sessionId);

        if ($turn === null) {
            return;
        }

        $session = AgentSessionResolver::forUpdate($command->sessionId)->locked()->one()->resolve();
        $turn->exit();
        $session->endTurn(true);
    }
}
