<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;

/**
 * Work the journal does itself that waits in the line of processes, such as the check of a plugin. A domain registers one
 * for each type of record it works on.
 */
interface JournalWork
{
    /**
     * Whether the record is of the type this work is done for.
     */
    public function isFor(RecordReference $work): bool;

    /**
     * Hands the work to its worker, once its process left the line. Work that goes on already stays as it is.
     */
    public function start(RecordReference $work): void;

    /**
     * Ends the work, whether it goes on or still waits; work that ended stays as it is.
     */
    public function stop(RecordReference $work): void;

    /**
     * Whether the actor may stop the work.
     */
    public function isStoppableBy(RecordReference $work, Actor $actor): bool;

    /**
     * What the work reported so far; none when it reported nothing.
     *
     * @param  RecordReference  $work
     * @return Option<string>
     */
    public function outputOf(RecordReference $work): Option;

    /**
     * The exit code of work that ended, zero when it passed; none while it waits or goes on.
     *
     * @param  RecordReference  $work
     * @return Option<int>
     */
    public function exitCodeOf(RecordReference $work): Option;
}
