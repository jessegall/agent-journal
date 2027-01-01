<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\Shareable;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Records\RecordReference;
use Illuminate\Support\Collection;
use Override;

/**
 * The root of a domain: a model addressed by its own id. Only a root is a command's target.
 *
 * @phpstan-consistent-constructor
 */
abstract class RootModel extends DomainModel
{
    /**
     * Deletes the record; the public link of one that can be shared ends with it, in the same transaction.
     */
    #[Override]
    public function delete(): bool|null
    {
        $deleted = parent::delete();

        if ($this instanceof Shareable) {
            SharedLink::closeRecord(new RecordReference($this->getMorphClass(), (string) $this->getKey()));
        }

        return $deleted;
    }

    /**
     * The actor a record belongs to, if it has a single owner.
     *
     * @return Option<string>
     */
    public function ownerActorId(): Option
    {
        return new None();
    }

    /**
     * The records another part of the journal may open by their id or number: all of them, unless the model leaves some
     * out.
     *
     * @return ModelQuery<static>
     */
    public static function offeredQuery(): ModelQuery
    {
        return static::query();
    }

    /**
     * The records a search goes over, with what a hit shows of them.
     *
     * @return ModelQuery<static>
     */
    public static function searchedQuery(): ModelQuery
    {
        return static::offeredQuery();
    }

    /**
     * The records the actor who acts now is shown: those offered, and any the model keeps for that actor alone.
     *
     * @return ModelQuery<static>
     */
    public static function shownQuery(): ModelQuery
    {
        return static::offeredQuery();
    }

    /**
     * The records the actor who acts now may open and change: all of them, unless the model keeps some for one actor.
     *
     * @return ModelQuery<static>
     */
    public static function reachableQuery(): ModelQuery
    {
        return static::query();
    }

    /**
     * The roots with these ids by their id, in the order of their ids; an id no root has
     * or that the actor may not open is left out.
     *
     * @param  list<string>  $ids
     * @return Collection<string, static>
     */
    public static function findReachable(array $ids): Collection
    {
        $query = static::reachableQuery();

        return $query->whereKey($ids)
            ->orderBy($query->getModel()->getKeyName())
            ->get()
            ->toBase()
            ->keyBy(static fn (self $root): string => $root->getKey());
    }

    /**
     * The root with this id; none when there is none.
     *
     * @param  string  $id
     * @return Option<static>
     */
    public static function findById(string $id): Option
    {
        return static::query()->whereKey($id)->option();
    }
}
