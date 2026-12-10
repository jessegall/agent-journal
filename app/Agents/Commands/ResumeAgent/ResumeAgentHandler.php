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
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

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

        #[Optional]
        private AgentSessionResolver $session,

        private AgentResolver $agent,

    ) {}

    /**
     * @return \Generator<int, mixed, mixed, TurnRequest>
     */
    public function handle(ResumeAgentCommand $command): \Generator
    {
        $request = $command->request;

        $found = $this->session->ofAgent($command->request->agentId)->newestFirst()->running()->resolve();

        if ($found->isDefined()) {
            return $request->inSession($found->get());
        }

        $open = $this->commandForResume($command);

        if ($open === null) {
            return $request;
        }

        $opened = yield from $this->childResult($open);

        return $request->inSession(AgentSessionResolver::one($opened->id)->resolve());
    }

    private function commandForResume(ResumeAgentCommand $command): OpenSessionCommand|null
    {
        $session = $this->session->ofAgent($command->request->agentId)->newestFirst()->resolve();
        $agent = $this->agent->byId($command->request->agentId)->resolve();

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
