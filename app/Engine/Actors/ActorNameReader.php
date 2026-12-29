<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Models\Actor;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;
use Override;

/**
 * The names of actors, as the actors themselves carry them.
 */
final readonly class ActorNameReader implements Contracts\ActorNameReader
{
    public function __construct(private PageMemory $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function namesOf(array $actorIds): array
    {
        return $this->page->rememberEach(self::class, $actorIds, self::readNames(...));
    }

    /**
     * The names of the actors as they are stored, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    private static function readNames(array $actorIds): array
    {
        return Actor::query()->whereKey($actorIds)->inPartsById()->mapWithKeys(self::nameById(...))->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function namesOfOwners(Collection $records): array
    {
        $actorIds = $records->pluck('actor_id')->map(strval(...))->unique()->values()->all();
        $names = array_combine($actorIds, $actorIds);

        return array_replace($names, $this->namesOf($actorIds));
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
