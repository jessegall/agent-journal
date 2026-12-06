<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessEvent;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\ProcessEventResolverMakers;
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
 * The ProcessEvent records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProcessEventResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProcessEvent>
 *
 * @method static ScopedRecords<ProcessEvent, ProcessEventResolver<ProcessEvent> & RecordResolver<ProcessEvent>, ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent>, ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent>, ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent>> atSequence(ProcessRun $run, int $sequence)
 */
class ProcessEventResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProcessEventResolverMakers<T>
     */
    use ProcessEventResolverMakers;

    /**
     * The run's event at this sequence; none before it.
     *
     * @return ScopedRecords<ProcessEvent, ProcessEventResolver<ProcessEvent> & RecordResolver<ProcessEvent>, ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent>, ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent>, ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent>>
     */
    protected static function scopeAtSequence(ProcessRun $run, int $sequence): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($run)->atSequence($sequence));
    }

    /**
     * The place the run's next event takes.
     *
     * @return ProcessEventResolver<int>
     */
    public static function nextSequenceOf(ProcessRun $run): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNextSequenceOf($query, $run));
    }

    /**
     * @param  JournalBuilder<ProcessEvent>  $query
     */
    private static function readNextSequenceOf(JournalBuilder $query, ProcessRun $run): int
    {
        return (int) $query->ofRun($run)->max('sequence') + 1;
    }

    /**
     * The run's event at this place, if one is recorded there.
     *
     * @return ProcessEventResolver<Option<ProcessEvent>>
     */
    public static function atSequenceOf(ProcessRun $run, int $sequence): self
    {
        return new self(static fn (JournalBuilder $query) => self::readAtSequenceOf($query, $run, $sequence));
    }

    /**
     * @param  JournalBuilder<ProcessEvent>  $query
     * @return Option<ProcessEvent>
     */
    private static function readAtSequenceOf(JournalBuilder $query, ProcessRun $run, int $sequence): Option
    {
        return $query->ofRun($run)->atSequence($sequence)->option();
    }
}
