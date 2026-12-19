<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The type of actor that an agent is.
 */
final readonly class AgentActorType implements ActorType
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'Agent';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return Agent::query()->forActorIds([$actor->actorId()])->exists();
    }
}
