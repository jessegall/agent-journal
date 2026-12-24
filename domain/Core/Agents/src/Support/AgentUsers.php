<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorUserSource;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Tells which user an agent works for.
 */
final readonly class AgentUsers implements ActorUserSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function userIdOf(string $actorId): Option
    {
        return Agent::ownerIdOf($actorId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsOf(string $userId): array
    {
        return Agent::query()->ownedBy($userId)->pluck('actor_id')->values()->all();
    }
}
