<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\ModelMissing;
use App\Sessions\AgentSessions;
use App\Sessions\Resources\TurnRequest;

/**
 * Keeps the request on the agent's running session, or starts the agent's next session like its last one when none
 * runs; an agent that never ran, or a retired one, keeps the request as it is, and its admission closes it.
 */
final readonly class ResumeAgentHandler implements CommandHandler
{
    public function __construct(private AgentSessions $sessions) {}

    public function handle(ResumeAgentCommand $command): TurnRequest
    {
        $request = $command->request;
        $live = AgentSession::findLiveOf($request->agentId);

        if ($live !== null) {
            return $request->inSession($live);
        }

        $latest = AgentSession::findLatestOf($request->agentId);
        $agent = Agent::findWithId($request->agentId)->getOrThrow(ModelMissing::for(Agent::class, $request->agentId));

        if ($latest === null || $agent->isRetired()) {
            return $request;
        }

        return $request->inSession(
            $this->sessions->start($agent, $latest->driver_key, $latest->account_id, $latest->model, $latest->effort),
        );
    }
}
