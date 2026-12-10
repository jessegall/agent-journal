<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Actors;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\RecipientActor;
use App\Agents\Models\Agent;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\ActorNameRegistry;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The names of the actors, each asked of the actor itself: every user named, and every agent named that the current
 * actor may see; one read per type.
 *
 * @extends AbstractResolver<ActorNameRegistry>
 *
 * @deprecated
 */
#[Scoped]
final class ActorNameResolver extends AbstractResolver
{
    /**
     * @param  list<ActorReference>  $actors
     */
    public function __construct(private readonly array $actors) {}

    /**
     * @param  list<ActorReference>  $actors
     */
    public static function of(array $actors): self
    {
        return self::construct(actors: $actors);
    }

    protected function resolveValue(): ActorNameRegistry
    {
        $userIds = $this->idsOf(User::storedType());
        $users = UserResolver::collection($userIds)->resolve();
        $agentIds = $this->idsOf(Agent::storedType());
        $named = AgentResolver::collection($agentIds)->resolve();
        $agents = $named;

        return new ActorNameRegistry([
            User::storedType() => self::namesOf($users),
            Agent::storedType() => self::namesOf($agents),
        ]);
    }

    /**
     * The ids of the actors of this type, each once.
     *
     * @return list<string>
     */
    private function idsOf(string $type): array
    {
        $ofType = array_filter($this->actors, static fn (ActorReference $actor) => $actor->type === $type);
        $ids = array_map(static fn (ActorReference $actor) => $actor->id, $ofType);
        $unique = array_unique($ids);

        return array_values($unique);
    }

    /**
     * Each actor's name keyed by its id.
     *
     * @param  Collection<int, User>|Collection<int, Agent>  $actors
     * @return array<string, string>
     */
    private static function namesOf(Collection $actors): array
    {
        return $actors->mapWithKeys(static fn (RecipientActor $actor) => [$actor->actorId() => $actor->displayName()])->all();
    }
}
