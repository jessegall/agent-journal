<?php

declare(strict_types=1);

namespace App\Agents\Commands\RequestAgentSessionDeparture;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;

/**
 * Makes the one change of the agent session its command names.
 *
 * @deprecated
 */
final readonly class RequestAgentSessionDepartureHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentSessionResolver $session,

    ) {}

    public function handle(RequestAgentSessionDepartureCommand $command): void
    {
        $agentSession = $this->session->byId($command->agentSessionId)->resolve();

        $agentSession->requestDeparture(CarbonImmutable::now());
    }
}
