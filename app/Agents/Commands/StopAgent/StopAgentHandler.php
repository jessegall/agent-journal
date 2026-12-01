<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Exceptions\StartRefused;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Sessions\AgentSessions;
use App\Sessions\SessionTokens;

final readonly class StopAgentHandler implements CommandHandler
{
    public function __construct(
        private Docker $docker,
        private AgentSessions $sessions,
        private SessionTokens $tokens,
    ) {}

    /**
     * @throws StartRefused
     */
    public function handle(StopAgentCommand $command): void
    {
        $agent = Agent::query()->findOrFail($command->agentId);
        $session = AgentSession::findLiveOf($agent->id) ?? throw StartRefused::notRunning($agent->name);

        if ($session->container_id !== null) {
            $this->docker->stopContainer($session->container_id);
        }

        $this->sessions->end($session);
        $this->tokens->revoke($session);
    }
}
