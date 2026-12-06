<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Enums\FolderReportStatus;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\Generated\ProjectExportAttemptResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProjectExportAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProjectExportAttemptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ProjectExportAttempt>
 *
 * @method static ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt> oneById(string $id)
 * @method static ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt> optionalById(string $id)
 * @method static ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt> manyById(string ...$ids)
 * @method static ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>> openForActor()
 * @method static ScopedRecordSelection<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>> waitingByDigest(string $codeDigest)
 * @method static ProjectExportAttemptResolver<bool> isWaitingFor(string $codeDigest)
 * @method static ProjectExportAttemptResolver<FolderReportStatus> folderReportStatus(string $codeDigest)
 * @method static ProjectExportAttemptResolver<ProjectExportAttempt|null> liveForActor()
 */
class ProjectExportAttemptResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProjectExportAttemptResolverMakers<T>
     */
    use ProjectExportAttemptResolverMakers;

    /**
     * The acting owner's requests that still wait, which a new request replaces.
     *
     * @return ScopedRecordSelection<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>>
     */
    protected static function scopeOpenForActor(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->open()->limit(50));
    }

    /**
     * The waiting request whose one-time code has this digest, whoever made it, locked for its report.
     *
     * @return ScopedRecordSelection<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>>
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
