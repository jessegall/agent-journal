<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Sessions\Concerns\TurnDispatchResolverIdeSupport;
use App\Resolvers\Sessions\Scopes\TurnDispatchResolverScopes;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The TurnDispatch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TurnDispatch>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static TurnDispatchResolver<TurnDispatch> one(string $id)
 * @method static TurnDispatchResolver<Option<TurnDispatch>> option(string $id)
 * @method static TurnDispatchResolver<Collection<int, TurnDispatch>> collection(string|iterable ...$ids)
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
