<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Domain\Reporting\Models\ReporterRun;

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
    /**
     * @return class-string<ReporterRun>
     */
    public static function modelClass(): string
    {
        return ReporterRun::class;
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
