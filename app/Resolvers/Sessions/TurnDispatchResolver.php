<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\ModelResolver;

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
    /**
     * @return class-string<TurnDispatch>
     */
    public static function modelClass(): string
    {
        return TurnDispatch::class;
    }
}
