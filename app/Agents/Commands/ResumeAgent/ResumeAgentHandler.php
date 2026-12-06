<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Data\TurnRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AgentScope;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentSession::class, [
    new AgentScope('request.agentId'),
    new PredicateScope('newestFirst'),
])]

// ----------[ Class ]----------

/**
 * Keeps the request on the agent's running session, or starts the agent's next session like its last one when none
 * runs; an agent that never ran, or a retired one, keeps the request as it is, and its admission closes it.
 */

#[AtomicChildren('The steps lifted out of AgentSessionService belong to this action.')]
final readonly class ResumeAgentHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL)]
        private AgentSessionResolver $session,

        #[Bind('request.agentId')]
        private AgentResolver $agent,

    ) {}

    /**
     * @return \Generator<int, mixed, mixed, TurnRequest>
     */
    public function handle(ResumeAgentCommand $command): \Generator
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
            AgentSessionResolver::one(yield from Child::result(new OpenSessionCommand($agent->id, $latest->driver_key, $latest->account_id, $latest->model, $latest->effort)))->resolve(),
        );
    }
}
