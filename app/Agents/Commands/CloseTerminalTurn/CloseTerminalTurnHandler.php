<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseTerminalTurn;

use App\Agents\Commands\EndAgentSessionTurn\EndAgentSessionTurnCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * @deprecated
 */
#[Atomic]
final readonly class CloseTerminalTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * The terminal turn ends cleanly and the session waits for its next prompt; a turn of another session is left alone.
     *
     * @return Generator<int, EndAgentSessionTurnCommand, mixed, void>
     */
    public function handle(CloseTerminalTurnCommand $command): Generator
    {
        $session = $this->session->byId($command->sessionId)->resolve();

        $found = $session->turnOf($command->turnId);

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        $turn->exit();

        yield new EndAgentSessionTurnCommand($session->id, true);
    }
}
