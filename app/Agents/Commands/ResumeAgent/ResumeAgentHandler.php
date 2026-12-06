<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\AgentSessionService;
use App\Sessions\Data\TurnRequest;

/**
 * Keeps the request on the agent's running session, or starts the agent's next session like its last one when none
 * runs; an agent that never ran, or a retired one, keeps the request as it is, and its admission closes it.
 */
final readonly class ResumeAgentHandler implements CommandHandler
{
    public function __construct(private AgentSessionService $sessions) {}

    public function handle(ResumeAgentCommand $command): TurnRequest
    {
        $request = $command->request;
        $live = AgentSessionResolver::liveOf($request->agentId)->optional()->resolve()->getOrElse(null);

        if ($live !== null) {
            return $request->inSession($live);
        }

        $latest = AgentSessionResolver::latestOf($request->agentId)->optional()->resolve()->getOrElse(null);
        $agent = Agent::findRequired($request->agentId);

        if ($latest === null || $agent->isRetired()) {
            return $request;
        }

        return $request->inSession(
            $this->sessions->start($agent, $latest->driver_key, $latest->account_id, $latest->model, $latest->effort),
        );
    }
}
