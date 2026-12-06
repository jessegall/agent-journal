<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Models\User;
use App\Actors\Contracts\ActorLabelProvider;
use App\Actors\Contracts\CurrentActor;

/**
 * Users' display names; every signed-in actor may see them, as it may see assignees' names.
 */
final readonly class UserActorLabelProvider implements ActorLabelProvider
{
    public function __construct(private CurrentActor $actors) {}

    /**
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array
    {
        $this->actors->actor();
        $uniqueIds = array_unique($actorIds);
        $ids = array_values($uniqueIds);

        return User::query()->whereKey($ids)->get()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->name])
            ->all();
    }
}
