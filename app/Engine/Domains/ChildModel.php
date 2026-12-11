<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Exceptions\ChildModelReadRefused;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * A model that only exists under its root. It is reached through its root's relations and never read on its own: every
 * static query method refuses.
 */
abstract class ChildModel extends DomainModel
{
    // ----------[ Constructors ]----------

    /**
     * The child with this id under the root, locked for the running command; refused when the root has none.
     */
    public static function lockedUnder(DomainModel $root, string $id): static
    {
        $child = new static();
        $foreignKey = $child->root()->getForeignKeyName();

        return $child->newQuery()->where($foreignKey, $root->getKey())->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Relations ]----------

    /**
     * The record this one belongs to.
     *
     * @return BelongsTo<DomainModel, $this>
     */
    abstract public function root(): BelongsTo;

    // ----------[ Queries ]----------

    #[Override]
    public static function query()
    {
        throw ChildModelReadRefused::for(static::class);
    }

    #[Override]
    public static function all($columns = ['*'])
    {
        throw ChildModelReadRefused::for(static::class);
    }

    #[Override]
    public static function with($relations)
    {
        throw ChildModelReadRefused::for(static::class);
    }

    #[Override]
    public static function on($connection = null)
    {
        throw ChildModelReadRefused::for(static::class);
    }

    #[Override]
    public static function onWriteConnection()
    {
        throw ChildModelReadRefused::for(static::class);
    }

    #[Override]
    public static function destroy($ids)
    {
        throw ChildModelReadRefused::for(static::class);
    }

    #[Override]
    public static function __callStatic($method, $parameters)
    {
        throw ChildModelReadRefused::for(static::class);
    }
}
