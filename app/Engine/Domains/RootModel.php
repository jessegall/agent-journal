<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * The root of a domain: a model addressed by its own id. Only a root is a command's target.
 *
 * @phpstan-consistent-constructor
 */
abstract class RootModel extends DomainModel
{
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
     * The roots with these ids by their id, locked for the running command in the order of their ids; an id no root has
     * is left out.
     *
     * @param  list<string>  $ids
     * @return Collection<string, static>
     */
    public static function lockMany(array $ids): Collection
    {
        $query = new static()->newQuery();

        return $query->whereKey($ids)
            ->orderBy($query->getModel()->getKeyName())
            ->lockForUpdate()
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
