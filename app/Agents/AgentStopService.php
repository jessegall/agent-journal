<?php

declare(strict_types=1);

namespace App\Agents;

use App\Docker\Contracts\DockerService as Docker;
use App\Models\Agents\AgentSession;
use App\Sessions\AgentSessions;
use App\Sessions\SessionTokens;

/**
 * Ends an agent's session: the run of it that still goes stops, the session ends and its token no longer admits calls.
 */
final readonly class AgentStopService
{
    public function __construct(
        private Docker $docker,
        private AgentSessions $sessions,
        private SessionTokens $tokens,
    ) {}

    public function stop(AgentSession $session): void
    {
        if ($session->container_id !== null) {
            $this->docker->stopContainer($session->container_id);
        }

        $this->sessions->end($session);
        $this->tokens->revoke($session);
    }
}
