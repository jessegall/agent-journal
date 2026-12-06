<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseTerminalTurn;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class CloseTerminalTurnHandler implements CommandHandler
{
    public function __construct(
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver(lock: true)]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * The terminal turn ends cleanly and the session waits for its next prompt; a turn of another session is left alone.
     */
    public function handle(CloseTerminalTurnCommand $command): void
    {
        $found = $this->sessionTurnResolver->withIdInSession($command->turnId, $command->sessionId)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        $session = $this->agentSessionResolver->forUpdate($command->sessionId)->one()->resolve();
        $turn->exit();
        $session->endTurn(true);
    }
}
