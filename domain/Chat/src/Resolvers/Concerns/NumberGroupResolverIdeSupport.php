<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Concerns;

use App\Records\Models\NumberGroup;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Chat\Resolvers\NumberGroupResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of NumberGroupResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait NumberGroupResolverIdeSupport
{
    /**
     * @return class-string<NumberGroup>
     */
    public static function modelClass(): string
    {
        return NumberGroup::class;
    }

    /**
     * The NumberGroup of the id; a missing one is refused by name.
     *
     * @return NumberGroupResolver<NumberGroup>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The NumberGroup of the id, or none.
     *
     * @return NumberGroupResolver<Option<NumberGroup>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every NumberGroup of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return NumberGroupResolver<Collection<int, NumberGroup>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
