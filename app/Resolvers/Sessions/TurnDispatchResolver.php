<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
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
 * @method TurnDispatchResolver<TurnDispatch> one(string $id)
 * @method TurnDispatchResolver<Option<TurnDispatch>> option(string $id)
 * @method TurnDispatchResolver collection(string ...$ids)
 * @method TurnDispatchResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method TurnDispatchResolver<Collection<int, TurnDispatch>> collection(string ...$ids)
 * @phpstan-method TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> paginator(RecordPage $page, string ...$ids)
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
