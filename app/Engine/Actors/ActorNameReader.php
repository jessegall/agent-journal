<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Models\Actor;
use App\Engine\Options\Option;
use Override;

/**
 * The names of actors, as the actors themselves carry them.
 */
final readonly class ActorNameReader implements Contracts\ActorNameReader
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
     * {@inheritDoc}
     */
    #[Override]
    public function nameOf(string $actorId): string
    {
        return Option::fromArraysValue($this->namesOf([$actorId]), $actorId)->getOrElse($actorId);
    }

    /**
     * The name of the actor by its id.
     *
     * @param  Actor  $actor
     * @return array<string, string>
     */
    private static function nameById(Actor $actor): array
    {
        return [$actor->id => $actor->name()];
    }
}
