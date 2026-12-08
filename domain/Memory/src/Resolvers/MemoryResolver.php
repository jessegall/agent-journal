<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\Scopes\MemoryResolverScopes;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Memory records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Memory>
 */
class MemoryResolver extends ModelResolver
{
    use MemoryResolverScopes;

    /**
     * @return class-string<Memory>
     */
    public static function modelClass(): string
    {
        return Memory::class;
    }

    /**
     * The Memory of the id; a missing one is refused by name.
     *
     * @return MemoryResolver<Memory>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Memory of the id, or none.
     *
     * @return MemoryResolver<Option<Memory>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Memory of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return MemoryResolver<Collection<int, Memory>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * A memory that is not there, or not the caller's, is unavailable.
     */
    protected static function missing(string $id): Exception
    {
        return RecordUnavailable::forModel(Memory::class, $id);
    }
}
