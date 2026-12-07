<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgentSessionTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Makes the one change of the agent session its command names.
 */
final readonly class StartAgentSessionTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('agentSessionId'), Lock]
        private AgentSessionResolver $session,

    ) {}

    public function handle(StartAgentSessionTurnCommand $command): void
    {
        $agentSession = $this->session->resolve();

        $agentSession->startTurn();
    }
}
