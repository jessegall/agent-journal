<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineAttempt;
use App\Resolvers\Bus\Scopes\RoutineAttemptResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineAttempt>
 */
class RoutineAttemptResolver extends ModelResolver
{
    use RoutineAttemptResolverScopes;

    /**
     * @return class-string<RoutineAttempt>
     */
    public static function modelClass(): string
    {
        return RoutineAttempt::class;
    }

    /**
     * The RoutineAttempt of the id; a missing one is refused by name.
     *
     * @return RoutineAttemptResolver<RoutineAttempt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RoutineAttempt of the id, or none.
     *
     * @return RoutineAttemptResolver<Option<RoutineAttempt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RoutineAttempt of the ids, in key order; a missing one is refused by name.
     *
     * @return RoutineAttemptResolver<Collection<int, RoutineAttempt>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
