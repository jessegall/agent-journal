<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Bus\Contracts\CommandHandler;
use App\Exceptions\ModelMissing;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Sessions\AgentSessions;

/**
 * Starts the agent's next session like its last one when none runs; an agent with a session running, one that never
 * ran, or a retired one is left as it is.
 */
final readonly class ResumeAgentHandler implements CommandHandler
{
    public function __construct(private AgentSessions $sessions) {}

    public function handle(ResumeAgentCommand $command): void
    {
        $latest = AgentSession::findLatestOf($command->agentId);

        if ($latest === null || AgentSession::findLiveOf($command->agentId) !== null) {
            return;
        }

        $agent = Agent::findWithId($command->agentId)->getOrThrow(ModelMissing::for(Agent::class, $command->agentId));

        if ($agent->isRetired()) {
            return;
        }

        $this->sessions->start($agent, $latest->driver_key, $latest->account_id, $latest->model, $latest->effort);
    }
}
