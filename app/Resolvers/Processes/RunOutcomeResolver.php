<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\Generated\RunOutcomeResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RunOutcome records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RunOutcomeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<RunOutcome>
 *
 * @method static RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome> oneById(string $id)
 * @method static RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome> optionalById(string $id)
 * @method static RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome> manyById(string ...$ids)
 * @method static RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<RunOutcome, RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>, RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>, RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>, RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>> forRun(ProcessRun $run)
 * @method static ScopedRecordSelection<RunOutcome, RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>, RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>, RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>, RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>> forAttempt(string $attemptId)
 * @method static RunOutcomeResolver<int> versionFor(string $runId)
 * @method static RunOutcomeResolver<CarbonImmutable|null> newestNumberedForActor(string $actorId)
 */
class RunOutcomeResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use RunOutcomeResolverMakers<T>
     */
    use RunOutcomeResolverMakers;

    /**
     * The result of the run's current attempt, when one was recorded.
     *
     * @return ScopedRecordSelection<RunOutcome, RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>, RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>, RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>, RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>>
     */
    protected static function scopeForRun(ProcessRun $run): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAttempt($run->attempt_id));
    }

    /**
     * The attempt's result under its row lock, when one was recorded.
     *
     * @return ScopedRecordSelection<RunOutcome, RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>, RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>, RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>, RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>>
     */
    protected static function scopeForAttempt(string $attemptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAttempt($attemptId));
    }

    /**
     * The version of the run's result now; 0 while it has none.
     *
     * @return RunOutcomeResolver<int>
     */
    protected static function scopeVersionFor(string $runId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readVersionFor($query, $runId));
    }

    /**
     * @param  JournalBuilder<RunOutcome>  $query
     */
    private static function readVersionFor(JournalBuilder $query, string $runId): int
    {
        return (int) $query->ofRun($runId)->max('version');
    }

    /**
     * When the newest outcome of the actor's runs that went on under an output number was recorded, if one was.
     *
     * @return RunOutcomeResolver<CarbonImmutable|null>
     */
    protected static function scopeNewestNumberedForActor(string $actorId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNewestNumberedForActor($query, $actorId));
    }

    /**
     * @param  JournalBuilder<RunOutcome>  $query
     */
    private static function readNewestNumberedForActor(JournalBuilder $query, string $actorId): CarbonImmutable|null
    {
        $numberedRunIds = ProcessOutput::query()->acrossProjects()->runIds();
        $actorRunIds = ProcessRun::query()->acrossActors()->ofActorId($actorId)->ids();
        $newest = $query->ofRunsIn($numberedRunIds)->ofRunsIn($actorRunIds)->max('created_at');

        if ($newest === null) {
            return null;
        }

        return CarbonImmutable::parse((string) $newest);
    }
}
