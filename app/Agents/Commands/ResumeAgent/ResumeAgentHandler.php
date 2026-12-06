<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\AgentSessionService;
use App\Sessions\Data\TurnRequest;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\AgentScope;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentSession::class, [
    new AgentScope(new EntryValue('command.request.agentId')),
    new PredicateScope('newestFirst'),
])]

#[Scoped(Agent::class, [
    new IdScope(new EntryValue('command.request.agentId')),
])]

// ----------[ Class ]----------

/**
 * Keeps the request on the agent's running session, or starts the agent's next session like its last one when none
 * runs; an agent that never ran, or a retired one, keeps the request as it is, and its admission closes it.
 */
final readonly class ResumeAgentHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION)]
        private AgentSessionResolver $session,

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private AgentSessionService $sessions,

    ) {}

    public function handle(ResumeAgentCommand $command): TurnRequest
    {
        $request = $command->request;
        $found = $this->session->running()->resolve();

        if ($found->isDefined()) {
            $live = $found->get();

            return $request->inSession($live);
        }

        $found = $this->session->resolve();
        $agent = $this->agent->resolve();

        if ($found->isEmpty() || $agent->isRetired()) {
            return $request;
        }

        $latest = $found->get();

        return $request->inSession(
            $this->sessions->start($agent, $latest->driver_key, $latest->account_id, $latest->model, $latest->effort),
        );
    }
}
