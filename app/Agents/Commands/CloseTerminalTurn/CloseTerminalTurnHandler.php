<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseTerminalTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class CloseTerminalTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * The terminal turn ends cleanly and the session waits for its next prompt; a turn of another session is left alone.
     */
    public function handle(CloseTerminalTurnCommand $command): void
    {
        $session = $this->session->resolve();

        $found = $session->turnOf($command->turnId);

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        $turn->exit();
        $session->endTurn(true);
    }
}
