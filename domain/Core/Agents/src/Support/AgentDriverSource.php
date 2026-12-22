<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverSource;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The driver each agent runs its driver on, kept on the agent itself.
 */
final readonly class AgentDriverSource implements ActorDriverSource
{
    #[Override]
    public function driverOf(Actor $actor): Option
    {
        $agent = Agent::query()->forActorIds([$actor->actorId()])->option();

        return $agent->map(static fn (Agent $found): string => $found->driver);
    }

    #[Override]
    public function worksInAgentContainer(Actor $actor): bool
    {
        $agent = Agent::query()->forActorIds([$actor->actorId()])->option();

        return $agent->filter(static fn (Agent $found): bool => $found->worksInAgentContainer())->isDefined();
    }
}
