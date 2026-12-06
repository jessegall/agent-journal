<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Models\User;
use App\Actors\Contracts\ActorLabelProvider;
use App\Actors\Contracts\CurrentActor;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Users' display names; every signed-in actor may see them, as it may see assignees' names.
 */
final readonly class UserActorLabelProvider implements ActorLabelProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private UserResolver $user,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    /**
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array
    {
        $this->actors->actor();
        $uniqueIds = array_unique($actorIds);
        $ids = array_values($uniqueIds);

        return $this->user->collection(...$ids)->resolve()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->name])
            ->all();
    }
}
