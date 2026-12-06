<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessEvent;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\Generated\ProcessEventResolverMakers;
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
 * The ProcessEvent records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProcessEventResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ProcessEvent>
 *
 * @method static ProcessEventResolver<ProcessEvent> & RecordResolver<ProcessEvent> oneById(string $id)
 * @method static ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent> optionalById(string $id)
 * @method static ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent> manyById(string ...$ids)
 * @method static ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProcessEvent, ProcessEventResolver<ProcessEvent> & RecordResolver<ProcessEvent>, ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent>, ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent>, ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent>> atSequence(ProcessRun $run, int $sequence)
 * @method static ProcessEventResolver<int> nextSequenceFor(ProcessRun $run)
 * @method static ProcessEventResolver<Option<ProcessEvent>> atSequenceFor(ProcessRun $run, int $sequence)
 */
class ProcessEventResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProcessEventResolverMakers<T>
     */
    use ProcessEventResolverMakers;

    /**
     * The run's event at this sequence; none before it.
     *
     * @return ScopedRecordSelection<ProcessEvent, ProcessEventResolver<ProcessEvent> & RecordResolver<ProcessEvent>, ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent>, ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent>, ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent>>
     */
    protected static function scopeAtSequence(ProcessRun $run, int $sequence): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($run)->atSequence($sequence));
    }

    /**
     * The place the run's next event takes.
     *
     * @return ProcessEventResolver<int>
     */
    protected static function scopeNextSequenceFor(ProcessRun $run): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextSequenceFor($query, $run));
    }

    /**
     * @param  JournalBuilder<ProcessEvent>  $query
     */
    private static function readNextSequenceFor(JournalBuilder $query, ProcessRun $run): int
    {
        return (int) $query->ofRun($run)->max('sequence') + 1;
    }

    /**
     * The run's event at this place, if one is recorded there.
     *
     * @return ProcessEventResolver<Option<ProcessEvent>>
     */
    protected static function scopeAtSequenceFor(ProcessRun $run, int $sequence): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAtSequenceFor($query, $run, $sequence));
    }

    /**
     * @param  JournalBuilder<ProcessEvent>  $query
     * @return Option<ProcessEvent>
     */
    private static function readAtSequenceFor(JournalBuilder $query, ProcessRun $run, int $sequence): Option
    {
        return $query->ofRun($run)->atSequence($sequence)->option();
    }
}
