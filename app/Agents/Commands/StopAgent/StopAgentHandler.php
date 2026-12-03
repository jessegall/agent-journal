<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentStopService;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\AgentSessions;
use App\Support\Lifecycle\AgentLocks;

final readonly class StopAgentHandler implements CommandHandler
{
    public function __construct(
        private AgentStopService $stops,
        private AgentLocks $lifecycle,
        private AgentSessions $sessions,
    ) {}

    /**
     * @throws StartRefused
     */
    public function handle(StopAgentCommand $command): void
    {
        $agent = $this->lifecycle->lockExclusive($command->agentId);
        $this->sessions->holdChangeLock($agent->id);
        $session = AgentSession::findLiveOf($agent->id) ?? throw StartRefused::notRunning($agent->name);
        $this->stops->stop(AgentSession::findLockedForUpdate($session->id));
    }
}
