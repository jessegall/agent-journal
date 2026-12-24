<?php

declare(strict_types=1);

namespace Domain\Scripts\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use Domain\Scripts\Models\ScriptStoreValue;

/**
 * What a script keeps for one actor is that actor's and the user's behind it. What it keeps for itself is shared, like
 * the script.
 */
final readonly class ScriptStoreValuePolicy
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Whether the actor may clear the value.
     */
    public function delete(Actor $actor, ScriptStoreValue $storeValue): bool
    {
        return $storeValue->actor_id
            ->map($this->users->manages($actor, ?))
            ->getOrElse(true);
    }
}
