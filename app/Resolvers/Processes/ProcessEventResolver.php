<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessEvent;
use App\Processes\Models\ProcessRun;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProcessEvent records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessEvent>
 *
 * @method ProcessEventResolver one(string $id)
 * @method ProcessEventResolver option(string $id)
 * @method ProcessEventResolver collection(string ...$ids)
 * @method ProcessEventResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection atSequence(ProcessRun $run, int $sequence)
 * @method ProcessEventResolver nextSequenceFor(ProcessRun $run)
 * @method ProcessEventResolver atSequenceFor(ProcessRun $run, int $sequence)
 */
class ProcessEventResolver extends ModelResolver
{
    /**
     * @return class-string<ProcessEvent>
     */
    public static function modelClass(): string
    {
        return ProcessEvent::class;
    }

    /**
     * The run's event at this sequence; none before it.
     *
     * @return ScopedRecordSelection<ProcessEvent>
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
