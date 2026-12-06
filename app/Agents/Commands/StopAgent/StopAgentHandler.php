<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentStopService;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\AdvisoryLock;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;

final readonly class StopAgentHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $lockedAgentSessionResolver
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,

        #[Lock]
        private AgentSessionResolver $lockedAgentSessionResolver,

        #[Bind, Lock]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private AgentStopService $stops,
        private AdvisoryLock $locks,

    ) {}

    /**
     * @throws StartRefused
     */
    public function handle(StopAgentCommand $command): void
    {
        $agent = $this->agent->resolve();
        $this->locks->lock("agent-change:{$agent->id}", static fn () => null);
        $session = $this->agentSessionResolver->liveFor($agent->id)->resolveOrThrow(StartRefused::notRunning($agent->name));
        $this->stops->stop($this->lockedAgentSessionResolver->one($session->id)->resolve());
    }
}
