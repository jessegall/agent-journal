<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Exceptions\ChildModelReadRefused;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Override;

/**
 * A model that only exists under its root. It is reached through its root's relations and never read on its own: every
 * static query method refuses.
 *
 * @phpstan-consistent-constructor
 */
abstract class ChildModel extends DomainModel
{

    // ----------[ Constructors ]----------

    /**
     * The child with this id under the root, locked for the running command; refused when the root has none.
     */
    public static function findLockedUnder(DomainModel $root, string $id): static
    {
        $child = new static();
        $foreignKey = $child->root()->getForeignKeyName();

        return $child->newQuery()
            ->where($foreignKey, $root->getKey())
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * The children of every root the query holds, in one query, such as the files of all inboxes of an actor.
     *
     * @param  ModelQuery<covariant DomainModel>  $roots
     * @return ModelQuery<static>
     */
    public static function queryUnder(ModelQuery $roots): ModelQuery
    {
        $child = new static();
        $foreignKey = $child->root()->getForeignKeyName();

        return $child->newQuery()->whereIn($foreignKey, $roots->select('id'));
    }

    // ----------[ Relations ]----------

    /**
     * The record this one belongs to.
     *
     * @return BelongsTo<covariant DomainModel, covariant $this>
     */
    abstract public function root(): BelongsTo;

    // ----------[ Queries ]----------

    /**
     * @return mixed
     */
    #[Override]
    public static function query()
    {
        throw ChildModelReadRefused::for(static::class);
    }

    /**
     * Refuses to read every child.
     *
     * @param  list<string>|string  $columns
     */
    #[Override]
    public static function all($columns = ['*'])
    {
        throw ChildModelReadRefused::for(static::class);
    }

    /**
     * @param  $relations
     * @return mixed
     */
    #[Override]
    public static function with($relations)
    {
        throw ChildModelReadRefused::for(static::class);
    }

    /**
     * @param  $connection
     * @return mixed
     */
    #[Override]
    public static function on($connection = null)
    {
        throw ChildModelReadRefused::for(static::class);
    }

    /**
     * @return mixed
     */
    #[Override]
    public static function onWriteConnection()
    {
        throw ChildModelReadRefused::for(static::class);
    }

    /**
     * Refuses to delete children by their ids.
     *
     * @param  Collection<int, int|string>|array<int, int|string>|int|string  $ids
     */
    #[Override]
    public static function destroy($ids)
    {
        throw ChildModelReadRefused::for(static::class);
    }

    /**
     * Refuses every forwarded static call.
     *
     * @param  string  $method
     * @param  list<mixed>  $parameters
     */
    #[Override]
    public static function __callStatic($method, $parameters)
    {
        throw ChildModelReadRefused::for(static::class);
    }
}
