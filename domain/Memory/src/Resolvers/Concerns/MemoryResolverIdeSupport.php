<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of MemoryResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait MemoryResolverIdeSupport
{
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
}
