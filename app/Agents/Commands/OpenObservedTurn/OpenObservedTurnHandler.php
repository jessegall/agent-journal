<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenObservedTurn;

use App\Agents\Commands\StartAgentSessionTurn\StartAgentSessionTurnCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
final readonly class OpenObservedTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('request.sessionId'), Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * The typed prompt's turn runs from now, its prompt handed in; a session that already runs a turn opens none.
     *
     * @return Generator<int, StartAgentSessionTurnCommand, mixed, void>
     */
    public function handle(OpenObservedTurnCommand $command): Generator
    {
        $session = $this->session->resolve();

        if ($this->hasTurnAlready($session, $command)) {
            return;
        }

        $session->assertPolicyFrozen();

        $turn = $session->createSessionTurn($command->request);

        yield new StartAgentSessionTurnCommand($session->id);

        $turn->observePrompt();
    }

    /**
     * Whether the session runs or holds a turn, or the request has one already.
     */
    private function hasTurnAlready(AgentSession $session, OpenObservedTurnCommand $command): bool
    {
        return $session->liveTurn !== null || $session->turnOf($command->request->id)->isDefined();
    }
}
