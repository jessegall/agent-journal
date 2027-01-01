<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Models\Actor;
use App\Engine\Domains\PageMemory;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * The names of actors, as the actors themselves carry them.
 */
#[Scoped]
#[ReadsWholeTable('a name is any number of words, so only the stored names say where one ends', ['actors'])]
final readonly class ActorNameReader implements Contracts\ActorNameReader
{
    /**
     * The most names one text is read for.
     */
    private const int MENTION_LIMIT = 500;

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
     * {@inheritDoc}
     */
    #[Override]
    public function mentionedIn(string $text): array
    {
        return Actor::query()->mentionedIn($text)->limit(self::MENTION_LIMIT)->textsOf('name');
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
     * {@inheritDoc}
     */
    #[Override]
    public function namesOrGone(array $actorIds): array
    {
        return array_replace(array_fill_keys($actorIds, __('core.actors.gone')), $this->namesOf($actorIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function namesOfOwnersOrGone(Collection $records): array
    {
        return $this->namesOrGone($records->pluck('actor_id')->map(strval(...))->unique()->values()->all());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameOrGone(string $actorId): string
    {
        return $this->namesOrGone([$actorId])[$actorId];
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
