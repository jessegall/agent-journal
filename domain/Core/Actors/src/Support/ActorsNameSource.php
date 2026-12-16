<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Support;

use App\Engine\Actors\Contracts\ActorNameSource;
use Domain\Core\Actors\Models\Actor;
use Override;

/**
 * The names the actors go by, kept on the actors themselves.
 */
final readonly class ActorsNameSource implements ActorNameSource
{
    #[Override]
    public function namesOf(array $actorIds): array
    {
        return Actor::query()->whereKey($actorIds)->pluck('name', 'id')->all();
    }
}
