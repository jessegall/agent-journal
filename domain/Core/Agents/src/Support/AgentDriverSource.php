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
    public function __construct(private WalkedAgentReader $agents) {}

    #[Override]
    public function driverOf(Actor $actor): Option
    {
        $agent = $this->agents->agentOf($actor->actorId());

        return $agent->map(static fn (Agent $found): string => $found->driver);
    }

    #[Override]
    public function worksInAgentContainer(Actor $actor): bool
    {
        $agent = $this->agents->agentOf($actor->actorId());

        return $agent->filter(static fn (Agent $found): bool => $found->worksInAgentContainer())->isDefined();
    }
}
