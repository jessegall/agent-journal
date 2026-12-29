<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Actors\JournalActor;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Cache\CacheManager;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * The type of actor that an agent is.
 */
#[Scoped]
#[ActorKey('Agent')]
final readonly class AgentActorType implements ActorType
{
    /**
     * How long it is remembered that an actor is an agent, in seconds.
     */
    private const int KEPT_SECONDS = 86400;

    public function __construct(private CacheManager $cache) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return $this->includesId($actor->actorId());
    }

    /**
     * Whether the actor with the id is an agent, for one that is not read.
     */
    public function includesId(string $actorId): bool
    {
        if (JournalActor::hasId($actorId)) {
            return false;
        }

        $known = $this->cache->memo();

        if ($known->has(self::keyOf($actorId))) {
            return true;
        }

        $isAgent = Agent::query()->forActorIds([$actorId])->exists();

        // An agent stays one until it is deleted. Whoever is none may be made one a moment later, so that is not kept.
        if ($isAgent) {
            $known->put(self::keyOf($actorId), true, self::KEPT_SECONDS);
        }

        return $isAgent;
    }

    /**
     * Has a deleted agent looked for again.
     */
    public function forget(string $actorId): void
    {
        $this->cache->memo()->forget(self::keyOf($actorId));
    }

    /**
     * The cache key of whether the actor is an agent.
     */
    private static function keyOf(string $actorId): string
    {
        return "agent-actor:{$actorId}";
    }
}
