<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Projects\Generated\ProjectExportAttemptResolverMakers;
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
 * The ProjectExportAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProjectExportAttemptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProjectExportAttempt>
 *
 * @method static ScopedRecords<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>> openOfActor()
 * @method static ScopedRecords<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>> waitingByDigest(string $codeDigest)
 * @method static ScopedRecords<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>> ofActor(string $attemptId)
 */
class ProjectExportAttemptResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProjectExportAttemptResolverMakers<T>
     */
    use ProjectExportAttemptResolverMakers;

    /**
     * The acting owner's requests that still wait, which a new request replaces.
     *
     * @return ScopedRecords<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>>
     */
    protected static function scopeOpenOfActor(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->open()->limit(50));
    }

    /**
     * The waiting request whose one-time code has this digest, whoever made it, locked for its report.
     *
     * @return ScopedRecords<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>>
     */
    protected static function scopeWaitingByDigest(string $codeDigest): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()
            ->waitingOn($codeDigest));
    }

    /**
     * The acting owner's request with this id, when it belongs to that owner.
     *
     * @return ScopedRecords<ProjectExportAttempt, ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>, ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>>
     */
    protected static function scopeOfActor(string $attemptId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($attemptId));
    }
}
