<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sessions;

use App\Deprecated\Sessions\Models\TurnDispatch;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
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
 * Written by php tools/refactor resolver-methods:
 *
 * @method TurnDispatchResolver<T> byId(string $id)
 * @method TurnDispatchResolver<T> byIds(list<string> $ids)
 * @method TurnDispatchResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method TurnDispatchResolver<T> ignoringMissing()
 * @method TurnDispatchResolver<T> nextDue()
 * @method TurnDispatchResolver<T> heldBy(string $claim)
 * @method TurnDispatchResolver<T> claimedBatch(int $limit)
 * @method TurnDispatchResolver<T> createdBefore(CarbonImmutable $moment)
 * @method TurnDispatchResolver<T> createdAfter(CarbonImmutable $moment)
 * @method TurnDispatchResolver<T> oldestFirst()
 * @method TurnDispatchResolver<T> newestFirst()
 * @method TurnDispatchResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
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

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return TurnDispatchResolver<TurnDispatch>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return TurnDispatchResolver<Option<TurnDispatch>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return TurnDispatchResolver<Collection<int, TurnDispatch>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
