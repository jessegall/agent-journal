<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\Generated\SessionTurnResolverMakers;
use App\Sessions\Models\SessionTurn;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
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
 * @implements SubjectResolver<SessionTurn>
 *
 * @method static SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn> oneById(string $id)
 * @method static SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn> optionalById(string $id)
 * @method static SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn> manyById(string ...$ids)
 * @method static SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> ofSessions(list<string> $ids, int $limit)
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> reservedWithId(string $turnId)
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> withIdInSession(string $requestId, string $sessionId)
 * @method static ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>> liveOf(string $sessionId)
 * @method static SessionTurnResolver<SessionTurn> byId(string $turnId)
 * @method static SessionTurnResolver<list<string>> unwatchedIds()
 * @method static SessionTurnResolver<bool> hasAnyInSession(string $sessionId)
 * @method static SessionTurnResolver<list<string>> admittedLiveSessionIds()
 * @method static SessionTurnResolver<int> countCreatedSince(CarbonImmutable $since)
 */
class SessionTurnResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeReservedWithId(string $turnId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($turnId)->reserved());
    }

    /**
     * The turn of the request when it is a turn of this session, or null.
     *
     * @return ScopedRecords<SessionTurn, SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>, SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>, SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>, SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>>
     */
    protected static function scopeWithIdInSession(string $requestId, string $sessionId): ScopedRecords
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

    /**
     * The turn with this id.
     *
     * @return SessionTurnResolver<SessionTurn>
     */
    protected static function scopeById(string $turnId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readById($query, $turnId));
    }

    /**
     * @param  JournalBuilder<SessionTurn>  $query
     */
    private static function readById(JournalBuilder $query, string $turnId): SessionTurn
    {
        return $query->whereKey($turnId)->firstOrFail();
    }

    /**
     * The turns no watcher has seen for a minute, oldest first, at most a hundred.
     *
     * @return SessionTurnResolver<list<string>>
     */
    protected static function scopeUnwatchedIds(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readUnwatchedIds($query));
    }

    /**
     * @param  JournalBuilder<SessionTurn>  $query
     * @return list<string>
     */
    private static function readUnwatchedIds(JournalBuilder $query): array
    {
        $before = CarbonImmutable::now()->subMinute();
        $ids = $query->unwatchedSince($before)->oldestFirst()->limit(100)->pluck('id');

        return array_values($ids->all());
    }

    /**
     * Whether the session had a turn admitted.
     *
     * @return SessionTurnResolver<bool>
     */
    protected static function scopeHasAnyInSession(string $sessionId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasAnyInSession($query, $sessionId));
    }

    /**
     * @param  JournalBuilder<SessionTurn>  $query
     */
    private static function readHasAnyInSession(JournalBuilder $query, string $sessionId): bool
    {
        return $query->ofSession($sessionId)->exists();
    }

    /**
     * The ids of the sessions that had a turn admitted, are still running and were not asked to leave.
     *
     * @return SessionTurnResolver<list<string>>
     */
    protected static function scopeAdmittedLiveSessionIds(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readAdmittedLiveSessionIds($query));
    }

    /**
     * @param  JournalBuilder<SessionTurn>  $query
     * @return list<string>
     */
    private static function readAdmittedLiveSessionIds(JournalBuilder $query): array
    {
        $ids = $query->inLiveSessions()->pluck('session_id')->map(strval(...))->all();

        $uniqueIds = array_unique($ids);

        return array_values($uniqueIds);
    }

    /**
     * How many turns started since the moment.
     *
     * @return SessionTurnResolver<int>
     */
    protected static function scopeCountCreatedSince(CarbonImmutable $since): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountCreatedSince($query, $since));
    }

    /**
     * @param  JournalBuilder<SessionTurn>  $query
     */
    private static function readCountCreatedSince(JournalBuilder $query, CarbonImmutable $since): int
    {
        return $query->createdSince($since)->count();
    }
}
