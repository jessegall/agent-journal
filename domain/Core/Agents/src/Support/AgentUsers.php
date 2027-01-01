<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorUserSource;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Reads which user an agent works for.
 */
final readonly class AgentUsers implements ActorUserSource
{
    public function __construct(private PageMemory $page) {}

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
    public function userIdsOf(array $actorIds): array
    {
        return Agent::query()->whereIn('actor_id', $actorIds)->whereNotNull('owner_actor_id')->toBase()
            ->pluck('owner_actor_id', 'actor_id')->map(strval(...))->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsOf(string $userId): array
    {
        return $this->page->remember(
            self::class.$userId,
            static fn (): array => Agent::query()->ownedBy($userId)->textsOf('actor_id'),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsUnder(string $userId, array $actorIds): array
    {
        return Agent::query()->ownedBy($userId)->whereIn('actor_id', $actorIds)->textsOf('actor_id');
    }
}
