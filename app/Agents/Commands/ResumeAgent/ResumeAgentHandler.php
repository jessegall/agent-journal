<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Data\TurnRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AgentScope;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, new AgentScope('request.agentId'))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Keeps the request on the agent's running session, or starts the agent's next session like its last one when none
 * runs; an agent that never ran, or a retired one, keeps the request as it is, and its admission closes it.
 */
final readonly class ResumeAgentHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(AgentSessionResolver::NEWEST_FIRST)]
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
            return $request->inSession($found->get());
        }

        $open = $this->commandForResume();

        if ($open === null) {
            return $request;
        }

        $opened = yield from $this->childResult($open);

        return $request->inSession(AgentSessionResolver::one($opened->id)->resolve());
    }

    private function commandForResume(): OpenSessionCommand|null
    {
        $session = $this->session->resolve();
        $agent = $this->agent->resolve();

        if ($this->hasNoResumableSession($session, $agent)) {
            return null;
        }

        return new OpenSessionCommand($agent->id, $session->get()->options);
    }

    /** @param  \PhpOption\Option<*>  $session */
    private function hasNoResumableSession(Option $session, Agent $agent): bool
    {
        return $session->isEmpty() || $agent->isRetired();
    }
}
