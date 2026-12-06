<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Enums\FolderReportStatus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectExportAttempt;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 *
 * @method ProjectExportAttemptResolver one(string $id)
 * @method ProjectExportAttemptResolver option(string $id)
 * @method ProjectExportAttemptResolver collection(string ...$ids)
 * @method ProjectExportAttemptResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection openForActor()
 * @method ScopedRecordSelection waitingByDigest(string $codeDigest)
 * @method ProjectExportAttemptResolver isWaitingFor(string $codeDigest)
 * @method ProjectExportAttemptResolver folderReportStatus(string $codeDigest)
 * @method ProjectExportAttemptResolver liveForActor()
 */
class ProjectExportAttemptResolver extends ModelResolver
{
    /**
     * @return class-string<ProjectExportAttempt>
     */
    public static function modelClass(): string
    {
        return ProjectExportAttempt::class;
    }

    /**
     * A request that is not there has ended: its folder was confirmed, refused or given up.
     */
    protected static function missing(string $id): Exception
    {
        return ProjectFolderRefused::attemptEnded();
    }

    /**
     * The acting owner's requests that still wait, which a new request replaces.
     *
     * @return ScopedRecordSelection<ProjectExportAttempt>
     */
    protected static function scopeOpenForActor(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->open()->limit(50));
    }

    /**
     * The waiting request whose one-time code has this digest, whoever made it, locked for its report.
     *
     * @return ScopedRecordSelection<ProjectExportAttempt>
     */
    protected static function scopeWaitingByDigest(string $codeDigest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()
            ->waitingOn($codeDigest));
    }

    /**
     * Whether a live request waits on the code of this digest, so its folder script may be served.
     *
     * @return ProjectExportAttemptResolver<bool>
     */
    protected static function scopeIsWaitingFor(string $codeDigest): self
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
    protected static function scopeFolderReportStatus(string $codeDigest): self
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
    protected static function scopeLiveForActor(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLiveForActor($query));
    }

    /**
     * @param  JournalBuilder<ProjectExportAttempt>  $query
     */
    private static function readLiveForActor(JournalBuilder $query): ProjectExportAttempt|null
    {
        $newest = $query->newestFirst()->first();

        if ($newest !== null && $newest->isLive()) {
            return $newest;
        }

        return null;
    }
}
