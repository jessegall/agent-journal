<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\RunOutcomeResolverMakers;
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
 * The RunOutcome records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RunOutcomeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<RunOutcome>
 *
 * @method static ScopedRecords<RunOutcome, RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>, RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>, RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>, RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>> forRun(ProcessRun $run)
 * @method static ScopedRecords<RunOutcome, RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>, RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>, RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>, RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>> forAttempt(string $attemptId)
 */
class RunOutcomeResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RunOutcomeResolverMakers<T>
     */
    use RunOutcomeResolverMakers;

    /**
     * The result of the run's current attempt, when one was recorded.
     *
     * @return ScopedRecords<RunOutcome, RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>, RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>, RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>, RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>>
     */
    protected static function scopeForRun(ProcessRun $run): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAttempt($run->attempt_id));
    }

    /**
     * The attempt's result under its row lock, when one was recorded.
     *
     * @return ScopedRecords<RunOutcome, RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>, RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>, RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>, RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>>
     */
    protected static function scopeForAttempt(string $attemptId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAttempt($attemptId));
    }
}
