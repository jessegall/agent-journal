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
     * The class of the record every child of this class belongs to.
     *
     * @return class-string<DomainModel>
     */
    public static function rootClass(): string
    {
        return new static()->root()->getRelated()::class;
    }

    // ----------[ Relations ]----------

    /**
     * The link of a child to its root; refused when the record is of another class than that root.
     *
     * @param  DomainModel  $root
     * @return BelongsTo<covariant DomainModel, covariant static>
     */
    private static function linkTo(DomainModel $root): BelongsTo
    {
        $link = new static()->root();
        $rootClass = $link->getRelated()::class;

        if (! $root instanceof $rootClass) {
            throw ChildModelReadRefused::underAnother(static::class, $rootClass, $root::class);
        }

        return $link;
    }

    /**
     * The record this one belongs to.
     *
     * @return BelongsTo<covariant DomainModel, covariant $this>
     */
    abstract public function root(): BelongsTo;

    // ----------[ Getters ]----------

    /**
     * The child with this id under the root; refused when the root has none.
     */
    public static function findUnder(DomainModel $root, string $id): static
    {
        $link = self::linkTo($root);

        return new static()->newQuery()
            ->where($link->getForeignKeyName(), $root->getAttribute($link->getOwnerKeyName()))
            ->whereKey($id)
            ->firstOrFail();
    }

    /**
     * The children of every root the query holds, in one query, such as the files of all inboxes of an actor. A query
     * for every root adds no condition, as no child stands without one.
     *
     * @param  ModelQuery<covariant DomainModel>  $roots
     * @return ModelQuery<static>
     */
    public static function queryUnder(ModelQuery $roots): ModelQuery
    {
        $link = self::linkTo($roots->getModel());

        if (self::holdsEveryRoot($roots)) {
            return new static()->newQuery();
        }

        $rootKeys = $roots->select($link->getQualifiedOwnerKeyName());

        return new static()->newQuery()->whereIn($link->getForeignKeyName(), $rootKeys);
    }

    /**
     * Whether the query leaves out no root.
     *
     * @param  ModelQuery<covariant DomainModel>  $roots
     * @return bool
     */
    private static function holdsEveryRoot(ModelQuery $roots): bool
    {
        $query = $roots->toBase();

        $limits = [$query->wheres, $query->joins, $query->havings, $query->unions, $query->limit, $query->offset];

        return array_filter($limits) === [];
    }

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
