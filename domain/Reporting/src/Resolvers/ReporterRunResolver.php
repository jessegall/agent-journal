<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\Scopes\ReporterRunResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReporterRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReporterRun>
 */
class ReporterRunResolver extends ModelResolver
{
    use ReporterRunResolverScopes;

    /**
     * @return class-string<ReporterRun>
     */
    public static function modelClass(): string
    {
        return ReporterRun::class;
    }

    /**
     * The ReporterRun of the id; a missing one is refused by name.
     *
     * @return ReporterRunResolver<ReporterRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ReporterRun of the id, or none.
     *
     * @return ReporterRunResolver<Option<ReporterRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ReporterRun of the ids, in key order; a missing one is refused by name.
     *
     * @return ReporterRunResolver<Collection<int, ReporterRun>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The run the agent works on now; none when the agent runs no report.
     *
     * @return ScopedRecordSelection<ReporterRun>
     */
    public static function runningFor(ActorReference $reporter): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofReporter($reporter)->running());
    }

    /**
     * The newest run that filed its report; none when no report was filed yet.
     *
     * @return ScopedRecordSelection<ReporterRun>
     */
    public static function newestFiled(): ScopedRecordSelection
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
    public static function nextWindowStart(CarbonImmutable $firstStart): self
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
