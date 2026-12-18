<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\ModelNotFoundException;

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
     * The root with this id, locked for the running command; refused when there is none.
     */
    public static function findLockedOrFail(string $id): static
    {
        return static::findLocked($id)->getOrThrow(new ModelNotFoundException()->setModel(static::class, [$id]));
    }

    /**
     * The root with this id, locked for the running command; none when there is none.
     *
     * @param  string  $id
     * @return Option<static>
     */
    public static function findLocked(string $id): Option
    {
        return new static()->newQuery()->whereKey($id)->lockForUpdate()->option();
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
