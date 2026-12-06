<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentStopService;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\AgentSessionService;
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

final readonly class StopAgentHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $lockedAgentSessionResolver
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,

        #[Locked]
        private AgentSessionResolver $lockedAgentSessionResolver,

        // ----------[ Dependencies ]----------

        private AgentStopService $stops,
        private AgentLockService $lifecycle,
        private AgentSessionService $sessions,

    ) {}

    /**
     * @throws StartRefused
     */
    public function handle(StopAgentCommand $command): void
    {
        $agent = $this->lifecycle->lockExclusive($command->agentId);
        $this->sessions->holdChangeLock($agent->id);
        $session = $this->agentSessionResolver->liveFor($agent->id)->resolveOrThrow(StartRefused::notRunning($agent->name));
        $this->stops->stop($this->lockedAgentSessionResolver->one($session->id)->resolve());
    }
}
