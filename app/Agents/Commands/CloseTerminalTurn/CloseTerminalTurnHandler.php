<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseTerminalTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

final readonly class CloseTerminalTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Bind('sessionId'), Locked]
        private AgentSessionResolver $session,

        #[Resolver]
        private SessionTurnResolver $turn,

    ) {}

    /**
     * The terminal turn ends cleanly and the session waits for its next prompt; a turn of another session is left alone.
     */
    public function handle(CloseTerminalTurnCommand $command): void
    {
        $found = $this->turn->withIdInSession($command->turnId, $command->sessionId)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        $session = $this->session->resolve();
        $turn->exit();
        $session->endTurn(true);
    }
}
