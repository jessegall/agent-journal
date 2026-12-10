<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
#[Atomic]

final readonly class StopAgentHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private AgentSessionResolver $session,

        #[Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * @return Generator<int, RequestAgentSessionDepartureCommand, mixed, void>
     *
     * @throws StartRefused
     */
    public function handle(StopAgentCommand $command): Generator
    {
        $session = $this->session->liveForAgent($command->agentId)->resolve();

        if ($session->isEmpty()) {
            throw StartRefused::notRunning($this->agent->byId($command->agentId)->resolve()->name);
        }

        yield new RequestAgentSessionDepartureCommand($session->get()->id);
    }
}
