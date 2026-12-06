<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\SessionProjectResolverMakers;
use App\Sessions\Models\SessionProject;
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
 * The SessionProject records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SessionProjectResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SessionProject>
 *
 * @method static ScopedRecords<SessionProject, SessionProjectResolver<SessionProject> & RecordResolver<SessionProject>, SessionProjectResolver<Option<SessionProject>> & OptionResolver<SessionProject>, SessionProjectResolver<Collection<int, SessionProject>> & CollectionResolver<SessionProject>, SessionProjectResolver<LengthAwarePaginator<int, SessionProject>> & PaginatorResolver<SessionProject>> ofSession(string $sessionId)
 */
class SessionProjectResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SessionProjectResolverMakers<T>
     */
    use SessionProjectResolverMakers;

    /**
     * The session's projects, the one it starts in first.
     *
     * @return ScopedRecords<SessionProject, SessionProjectResolver<SessionProject> & RecordResolver<SessionProject>, SessionProjectResolver<Option<SessionProject>> & OptionResolver<SessionProject>, SessionProjectResolver<Collection<int, SessionProject>> & CollectionResolver<SessionProject>, SessionProjectResolver<LengthAwarePaginator<int, SessionProject>> & PaginatorResolver<SessionProject>>
     */
    protected static function scopeOfSession(string $sessionId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSession($sessionId)->mainFirst());
    }
}
