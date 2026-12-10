<?php

declare(strict_types=1);

namespace App\Agents\Commands\EndAgentSessionTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Makes the one change of the agent session its command names.
 */
final readonly class EndAgentSessionTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('agentSessionId'), Lock]
        private AgentSessionResolver $session,

    ) {}

    public function handle(EndAgentSessionTurnCommand $command): void
    {
        $agentSession = $this->session->resolve();

        $agentSession->endTurn($command->isClean);
    }
}
