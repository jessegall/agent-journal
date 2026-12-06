<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\AgentSessionService;
use App\Sessions\Data\TurnRequest;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Keeps the request on the agent's running session, or starts the agent's next session like its last one when none
 * runs; an agent that never ran, or a retired one, keeps the request as it is, and its admission closes it.
 */
final readonly class ResumeAgentHandler implements CommandHandler
{
    public function __construct(
        private AgentSessionService $sessions,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private AgentResolver $agentResolver,
    ) {}

    public function handle(ResumeAgentCommand $command): TurnRequest
    {
        $request = $command->request;
        $found = $this->agentSessionResolver->liveFor($request->agentId)->optional()->resolve();

        if ($found->isDefined()) {
            $live = $found->get();

            return $request->inSession($live);
        }

        $found = $this->agentSessionResolver->latestFor($request->agentId)->optional()->resolve();
        $agent = $this->agentResolver->oneById($request->agentId)->resolve();

        if ($found->isEmpty() || $agent->isRetired()) {
            return $request;
        }

        $latest = $found->get();

        return $request->inSession(
            $this->sessions->start($agent, $latest->driver_key, $latest->account_id, $latest->model, $latest->effort),
        );
    }
}
