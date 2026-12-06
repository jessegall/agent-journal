<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentStopService;
use App\Agents\Exceptions\StartRefused;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\AgentSessionService;
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Resolver;

final readonly class StopAgentHandler implements CommandHandler
{
    public function __construct(
        private AgentStopService $stops,
        private AgentLockService $lifecycle,
        private AgentSessionService $sessions,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * @throws StartRefused
     */
    public function handle(StopAgentCommand $command): void
    {
        $agent = $this->lifecycle->lockExclusive($command->agentId);
        $this->sessions->holdChangeLock($agent->id);
        $session = $this->agentSessionResolver->liveOf($agent->id)->optional()->resolve()->getOrElse(null) ?? throw StartRefused::notRunning($agent->name);
        $this->stops->stop($this->agentSessionResolver->forUpdate($session->id)->locked()->one()->resolve());
    }
}
