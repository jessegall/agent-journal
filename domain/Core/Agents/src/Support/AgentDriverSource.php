<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverSource;
use Domain\Core\Agents\Models\Agent;
use Override;
use PhpOption\Option;

/**
 * The driver each agent runs its program on, kept on the agent itself.
 */
final readonly class AgentDriverSource implements ActorDriverSource
{
    #[Override]
    public function driverOf(Actor $actor): Option
    {
        $agent = Agent::query()->ofActorIds([$actor->getKey()])->option();

        return $agent->map(static fn (Agent $found): string => $found->driver);
    }
}
