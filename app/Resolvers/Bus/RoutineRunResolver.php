<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineRun;
use App\Resolvers\Bus\Scopes\RoutineRunResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineRun>
 */
class RoutineRunResolver extends ModelResolver
{
    use RoutineRunResolverScopes;

    /**
     * @return class-string<RoutineRun>
     */
    public static function modelClass(): string
    {
        return RoutineRun::class;
    }

    /**
     * The RoutineRun of the id; a missing one is refused by name.
     *
     * @return RoutineRunResolver<RoutineRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RoutineRun of the id, or none.
     *
     * @return RoutineRunResolver<Option<RoutineRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RoutineRun of the ids, in key order; a missing one is refused by name.
     *
     * @return RoutineRunResolver<Collection<int, RoutineRun>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
