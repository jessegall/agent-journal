<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<ReporterRun>
 *
 * @method static ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun> oneById(string $id)
 * @method static ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun> optionalById(string $id)
 * @method static ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun> manyById(string ...$ids)
 * @method static ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ReporterRun, ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>, ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>, ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>, ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>> runningFor(ActorReference $reporter)
 * @method static ScopedRecordSelection<ReporterRun, ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>, ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>, ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>, ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>> newestFiled()
 * @method static ReporterRunResolver<bool> hasStartedSince(CarbonImmutable $moment)
 * @method static ReporterRunResolver<CarbonImmutable> nextWindowStart(CarbonImmutable $firstStart)
 */
class ReporterRunResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ReporterRunResolverMakers<T>
     */
    use ReporterRunResolverMakers;

    /**
     * The run the agent works on now; none when the agent runs no report.
     *
     * @return ScopedRecordSelection<ReporterRun, ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>, ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>, ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>, ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>>
     */
    protected static function scopeRunningFor(ActorReference $reporter): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofReporter($reporter)->running());
    }

    /**
     * The newest run that filed its report; none when no report was filed yet.
     *
     * @return ScopedRecordSelection<ReporterRun, ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>, ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>, ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>, ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>>
     */
    protected static function scopeNewestFiled(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->filed()->newestWindowFirst());
    }

    /**
     * Whether any run started at or after the moment.
     *
     * @return ReporterRunResolver<bool>
     */
    protected static function scopeHasStartedSince(CarbonImmutable $moment): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasStartedSince($query, $moment));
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
    protected static function scopeNextWindowStart(CarbonImmutable $firstStart): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextWindowStart($query, $firstStart));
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
