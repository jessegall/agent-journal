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
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function namesOf(array $actorIds): array
    {
        return Actor::query()->findMany($actorIds)->mapWithKeys(self::nameById(...))->all();
    }

    /**
     * The actor's name by its id.
     *
     * @param  Actor  $actor
     * @return array<string, string>
     */
    private static function nameById(Actor $actor): array
    {
        return [
            $actor->id => $actor->name(),
        ];
    }
}
