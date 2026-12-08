<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineEntry;
use App\Resolvers\Bus\Scopes\RoutineEntryResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineEntry>
 */
class RoutineEntryResolver extends ModelResolver
{
    use RoutineEntryResolverScopes;

    /**
     * @return class-string<RoutineEntry>
     */
    public static function modelClass(): string
    {
        return RoutineEntry::class;
    }

    /**
     * The RoutineEntry of the id; a missing one is refused by name.
     *
     * @return RoutineEntryResolver<RoutineEntry>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RoutineEntry of the id, or none.
     *
     * @return RoutineEntryResolver<Option<RoutineEntry>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RoutineEntry of the ids, in key order; a missing one is refused by name.
     *
     * @return RoutineEntryResolver<Collection<int, RoutineEntry>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
