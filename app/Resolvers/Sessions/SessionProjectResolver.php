<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Projects\Models\Project;
use App\Sessions\Data\SessionProjectVersion;
use App\Sessions\Models\SessionProject;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SessionProject records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SessionProject>
 *
 * @method SessionProjectResolver one(string $id)
 * @method SessionProjectResolver option(string $id)
 * @method SessionProjectResolver collection(string ...$ids)
 * @method SessionProjectResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forSession(string $sessionId)
 * @method SessionProjectResolver holderSessionIds(string $projectId)
 * @method SessionProjectResolver hasVersion(SessionProjectVersion $version)
 * @method SessionProjectResolver hasProject(string $sessionId, string $projectId)
 */
class SessionProjectResolver extends ModelResolver
{
    /**
     * @return class-string<SessionProject>
     */
    public static function modelClass(): string
    {
        return SessionProject::class;
    }

    /**
     * The session's projects, the one it starts in first.
     *
     * @return ScopedRecordSelection<SessionProject>
     */
    protected static function scopeForSession(string $sessionId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSession($sessionId)->mainFirst());
    }

    /**
     * The sessions whose container took the project and has not given it back.
     *
     * @return SessionProjectResolver<list<string>>
     */
    protected static function scopeHolderSessionIds(string $projectId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHolderSessionIds($query, $projectId));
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
    protected static function scopeHasVersion(SessionProjectVersion $version): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasVersion($query, $version));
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
    protected static function scopeHasProject(string $sessionId, string $projectId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasProject($query, $sessionId, $projectId));
    }

    /**
     * @param  JournalBuilder<SessionProject>  $query
     */
    private static function readHasProject(JournalBuilder $query, string $sessionId, string $projectId): bool
    {
        return $query->ofSession($sessionId)->holding($projectId)->exists();
    }
}
