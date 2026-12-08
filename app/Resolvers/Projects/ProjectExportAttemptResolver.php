<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\Concerns\ProjectExportAttemptResolverIdeSupport;
use App\Resolvers\Projects\Scopes\ProjectExportAttemptResolverScopes;
use App\Support\Resolver\ModelResolver;
use Exception;

/**
 * The ProjectExportAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProjectExportAttempt>
 */
class ProjectExportAttemptResolver extends ModelResolver
{
    use ProjectExportAttemptResolverIdeSupport;
    use ProjectExportAttemptResolverScopes;

    /**
     * A request that is not there has ended: its folder was confirmed, refused or given up.
     */
    protected static function missing(string $id): Exception
    {
        return ProjectFolderRefused::attemptEnded();
    }

    /**
     * The acting owner's newest request that still waits, which the Projects page shows.
     *
     * @return ProjectExportAttemptResolver<ProjectExportAttempt|null>
     */
    public static function liveForActor(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLiveForActor($query));
    }

    /**
     * @param  JournalBuilder<ProjectExportAttempt>  $query
     */
    private static function readLiveForActor(JournalBuilder $query): ProjectExportAttempt|null
    {
        $newest = $query->newestFirst()->first();

        if (self::isLiveAttempt($newest)) {
            return $newest;
        }

        return null;
    }

    /** @phpstan-assert-if-true !=null $attempt */
    private static function isLiveAttempt(ProjectExportAttempt|null $attempt = null): bool
    {
        return $attempt !== null && $attempt->isLive();
    }
}
