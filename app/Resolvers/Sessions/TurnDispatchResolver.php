<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TurnDispatch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TurnDispatch>
 *
 * @method TurnDispatchResolver one(string $id)
 * @method TurnDispatchResolver option(string $id)
 * @method TurnDispatchResolver collection(string ...$ids)
 * @method TurnDispatchResolver paginator(RecordPage $page, string ...$ids)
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
