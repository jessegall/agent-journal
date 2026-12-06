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
use Carbon\CarbonImmutable;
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

    /**
     * Whether any run started at or after the moment.
     *
     * @return ReporterRunResolver<bool>
     */
    public static function hasStartedSince(CarbonImmutable $moment): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasStartedSince($query, $moment));
    }

    /**
     * @param  JournalBuilder<ReporterRun>  $query
     */
    private static function readHasStartedSince(JournalBuilder $query, CarbonImmutable $moment): bool
    {
        return $query->startedSince($moment)->exists();
    }

    /**
     * When the newest run's window ended, where the next one starts; the moment given when none ran yet.
     *
     * @return ReporterRunResolver<CarbonImmutable>
     */
    public static function nextWindowStart(CarbonImmutable $firstStart): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNextWindowStart($query, $firstStart));
    }

    /**
     * @param  JournalBuilder<ReporterRun>  $query
     */
    private static function readNextWindowStart(JournalBuilder $query, CarbonImmutable $firstStart): CarbonImmutable
    {
        $newest = $query->newestWindowFirst()->first();

        if ($newest === null) {
            return $firstStart;
        }

        return $newest->window_until;
    }
}
