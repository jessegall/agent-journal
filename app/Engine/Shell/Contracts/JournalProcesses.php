<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\JournalProcessSupervisor;
use Illuminate\Container\Attributes\Bind;

/**
 * The processes that do work of the journal itself, each by the record it works on. The domain that does the work
 * reports its start here and its end with an event.
 */
#[Bind(JournalProcessSupervisor::class)]
interface JournalProcesses
{
    /**
     * The process of the work as it stands now, with its place in the line; none for work without a process.
     *
     * @param  RecordReference  $work
     * @return Option<ProcessObservation>
     */
    public function observationOf(RecordReference $work): Option;

    /**
     * Whether the process of the work left the line so long ago that its start got lost.
     */
    public function isStartLost(RecordReference $work): bool;

    /**
     * Records that the worker began the work.
     */
    public function recordStart(RecordReference $work): void;

    /**
     * Ends the process of work that ended, with its exit code and what it reported; a process that ended already stays
     * as it is.
     */
    public function end(RecordReference $work): void;
}
