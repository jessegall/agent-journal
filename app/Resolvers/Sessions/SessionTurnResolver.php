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
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SessionTurn>
 *
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> ofSessions(list<string> $ids, int $limit)
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> reservation(string $turnId)
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> ofRequest(string $requestId)
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> ofRequestIn(string $requestId, string $sessionId)
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> liveOf(string $sessionId)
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
    protected static function scopeOfSessions(array $ids, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSessions($ids)->oldestFirst()->limit($limit));
    }

    /**
     * The SessionTurn records named reservation.
     *
     * @return ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>>
     */
    protected static function scopeReservation(string $turnId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($turnId)->reserved());
    }

    /**
     * The SessionTurn records named ofRequest.
     *
     * @return ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>>
     */
    protected static function scopeOfRequest(string $requestId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($requestId));
    }

    /**
     * The turn of the request when it is a turn of this session, or null.
     *
     * @return ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>>
     */
    protected static function scopeOfRequestIn(string $requestId, string $sessionId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($requestId)->ofSession($sessionId));
    }

    /**
     * The session's live turn, reserved or running, if it has one.
     *
     * @return ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>>
     */
    protected static function scopeLiveOf(string $sessionId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->liveOf($sessionId));
    }
}
