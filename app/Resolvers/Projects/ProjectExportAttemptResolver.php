<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Enums\FolderReportStatus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\Scopes\ProjectExportAttemptResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use ProjectExportAttemptResolverScopes;

    /**
     * @return class-string<ProjectExportAttempt>
     */
    public static function modelClass(): string
    {
        return ProjectExportAttempt::class;
    }

    /**
     * The ProjectExportAttempt of the id; a missing one is refused by name.
     *
     * @return ProjectExportAttemptResolver<ProjectExportAttempt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProjectExportAttempt of the id, or none.
     *
     * @return ProjectExportAttemptResolver<Option<ProjectExportAttempt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProjectExportAttempt of the ids, in key order; a missing one is refused by name.
     *
     * @return ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * A request that is not there has ended: its folder was confirmed, refused or given up.
     */
    protected static function missing(string $id): Exception
    {
        return ProjectFolderRefused::attemptEnded();
    }

    /**
     * Whether a live request waits on the code of this digest, so its folder script may be served.
     *
     * @return ProjectExportAttemptResolver<bool>
     */
    public static function isWaitingFor(string $codeDigest): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsWaitingFor($query, $codeDigest));
    }

    /**
     * @param  JournalBuilder<ProjectExportAttempt>  $query
     */
    private static function readIsWaitingFor(JournalBuilder $query, string $codeDigest): bool
    {
        $attempt = $query->acrossActors()
            ->waitingOn($codeDigest)
            ->first();

        return $attempt !== null && $attempt->isLive();
    }

    /**
     * How the folder report of an export with this code digest stands; unavailable when none reported it.
     *
     * @return ProjectExportAttemptResolver<FolderReportStatus>
     */
    public static function folderReportStatus(string $codeDigest): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readFolderReportStatus($query, $codeDigest));
    }

    /**
     * @param  JournalBuilder<ProjectExportAttempt>  $query
     */
    private static function readFolderReportStatus(JournalBuilder $query, string $codeDigest): FolderReportStatus
    {
        $attempt = $query->acrossActors()->reportedWith($codeDigest)->option();

        return $attempt->map(self::reportStatusOf(...))->getOrElse(FolderReportStatus::Unavailable);
    }

    private static function reportStatusOf(ProjectExportAttempt $attempt): FolderReportStatus
    {
        return $attempt->report_status;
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
