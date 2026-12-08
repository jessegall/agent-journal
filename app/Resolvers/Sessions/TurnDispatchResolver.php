<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Sessions\Scopes\TurnDispatchResolverScopes;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TurnDispatch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TurnDispatch>
 */
class TurnDispatchResolver extends ModelResolver
{
    use TurnDispatchResolverScopes;

    /**
     * @return class-string<TurnDispatch>
     */
    public static function modelClass(): string
    {
        return TurnDispatch::class;
    }

    /**
     * The TurnDispatch of the id; a missing one is refused by name.
     *
     * @return TurnDispatchResolver<TurnDispatch>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The TurnDispatch of the id, or none.
     *
     * @return TurnDispatchResolver<Option<TurnDispatch>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every TurnDispatch of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return TurnDispatchResolver<Collection<int, TurnDispatch>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
