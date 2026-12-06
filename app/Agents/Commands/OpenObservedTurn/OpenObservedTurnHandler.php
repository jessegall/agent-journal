<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenObservedTurn;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;

final readonly class OpenObservedTurnHandler implements CommandHandler
{
    /**
     * The typed prompt's turn runs from now, its prompt handed in; a session that already runs a turn opens none.
     */
    public function handle(OpenObservedTurnCommand $command): void
    {
        $session = AgentSessionResolver::forUpdate($command->request->sessionId)->locked()->one()->resolve();
        $turn = SessionTurn::create($command->request);

        if ($turn === null) {
            return;
        }

        $session->startTurn();
        $turn->observePrompt();
    }
}
