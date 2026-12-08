<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Concerns;

use App\Records\Models\GlobalGroup;
use App\Resolvers\Records\GlobalGroupResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of GlobalGroupResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait GlobalGroupResolverIdeSupport
{
    /**
     * @return class-string<GlobalGroup>
     */
    public static function modelClass(): string
    {
        return GlobalGroup::class;
    }

    /**
     * The GlobalGroup of the id; a missing one is refused by name.
     *
     * @return GlobalGroupResolver<GlobalGroup>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The GlobalGroup of the id, or none.
     *
     * @return GlobalGroupResolver<Option<GlobalGroup>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every GlobalGroup of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return GlobalGroupResolver<Collection<int, GlobalGroup>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
