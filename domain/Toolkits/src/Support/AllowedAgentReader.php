<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentChangeAccess;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Toolkits\Exceptions\ToolkitRefused;

/**
 * Reads the agent a user may allow a program for, as it stands now.
 */
final readonly class AllowedAgentReader
{
    public function __construct(
        private AgentsApi $agents,
        private AgentChangeAccess $access,
        private UserReader $users,
        private ActorResolver $actors,
    ) {}

    /**
     * The agent of the actor id, for a user who may change it and an agent that starts on images; refused otherwise.
     *
     * @param  string  $agentActorId
     * @param  string  $userActorId
     * @return AgentContract
     *
     * @throws ToolkitRefused
     */
    public function requireAgent(string $agentActorId, string $userActorId): AgentContract
    {
        if (! $this->isUser($userActorId)) {
            throw ToolkitRefused::notAllowedByUser();
        }

        $agent = $this->agentFor($agentActorId, $userActorId)->getOrThrow(ToolkitRefused::mayNotChangeAgent());

        if (! $agent->worksInAgentContainer) {
            throw ToolkitRefused::agentOnMachine();
        }

        return $agent;
    }

    /**
     * The agent of the actor id; none when the other one is no user, or may not change it.
     *
     * @param  string  $agentActorId
     * @param  string  $userActorId
     * @return Option<AgentContract>
     */
    public function agentFor(string $agentActorId, string $userActorId): Option
    {
        if (! $this->isUser($userActorId)) {
            return new None();
        }

        $user = $this->actors->actorOf($userActorId);

        return $this->agents
            ->findFirst(AgentFilters::forActors($agentActorId))
            ->filter(fn (AgentContract $agent): bool => $this->access->mayChange($user, $agent->id));
    }

    /**
     * Whether the actor of the id is a user.
     */
    private function isUser(string $actorId): bool
    {
        return in_array($actorId, $this->users->ids(), true);
    }
}
