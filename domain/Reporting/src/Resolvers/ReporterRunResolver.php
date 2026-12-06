<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\Generated\ReporterRunResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReporterRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReporterRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ReporterRun>
 *
 * @method static ScopedRecords<ReporterRun, ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>, ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>, ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>, ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>> runningOf(ActorReference $reporter)
 * @method static ScopedRecords<ReporterRun, ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>, ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>, ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>, ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>> newestFiled()
 */
class ReporterRunResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ReporterRunResolverMakers<T>
     */
    use ReporterRunResolverMakers;

    /**
     * The run the agent works on now; none when the agent runs no report.
     *
     * @return ScopedRecords<ReporterRun, ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>, ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>, ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>, ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>>
     */
    protected static function scopeRunningOf(ActorReference $reporter): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofReporter($reporter)->running());
    }

    /**
     * The newest run that filed its report; none when no report was filed yet.
     *
     * @return ScopedRecords<ReporterRun, ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>, ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>, ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>, ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>>
     */
    protected static function scopeNewestFiled(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->filed()->newestWindowFirst());
    }
}
