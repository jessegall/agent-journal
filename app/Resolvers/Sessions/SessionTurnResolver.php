<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\SessionTurnResolverMakers;
use App\Sessions\Models\SessionTurn;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SessionTurn records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SessionTurnResolverMakers, which make:resolver rewrites.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SessionTurn>
 */
class SessionTurnResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SessionTurnResolverMakers<T>
     */
    use SessionTurnResolverMakers;

    /**
     * The turns of these sessions, oldest first, at most the limit.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>>
     */
    public static function ofSessions(array $ids, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSessions($ids)->oldestFirst()->limit($limit));
    }
}
