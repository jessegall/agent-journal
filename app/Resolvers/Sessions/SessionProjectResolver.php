<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\SessionProjectResolverMakers;
use App\Sessions\Data\SessionProjectVersion;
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

    /**
     * The sessions whose container took the project and has not given it back.
     *
     * @return SessionProjectResolver<list<string>>
     */
    public static function holderSessionIds(string $projectId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHolderSessionIds($query, $projectId));
    }

    /**
     * @param  JournalBuilder<SessionProject>  $query
     * @return list<string>
     */
    private static function readHolderSessionIds(JournalBuilder $query, string $projectId): array
    {
        return array_values($query->holding($projectId)->pluck('session_id')->all());
    }

    /**
     * Whether the session still holds the project at this version.
     *
     * @return SessionProjectResolver<bool>
     */
    public static function hasVersion(SessionProjectVersion $version): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasVersion($query, $version));
    }

    /**
     * @param  JournalBuilder<SessionProject>  $query
     */
    private static function readHasVersion(JournalBuilder $query, SessionProjectVersion $version): bool
    {
        return $query->ofSession($version->sessionId)->holding($version->projectId)
            ->whereKey($version->recordId)->atRevision($version->revision)->exists();
    }

    /**
     * Whether the session holds the project.
     *
     * @return SessionProjectResolver<bool>
     */
    public static function hasProject(string $sessionId, string $projectId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasProject($query, $sessionId, $projectId));
    }

    /**
     * @param  JournalBuilder<SessionProject>  $query
     */
    private static function readHasProject(JournalBuilder $query, string $sessionId, string $projectId): bool
    {
        return $query->ofSession($sessionId)->holding($projectId)->exists();
    }
}
