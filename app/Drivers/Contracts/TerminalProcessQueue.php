<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Drivers\Data\TerminalProcessStartData;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Engine\Shell\Data\UsedMemoryData;

/**
 * Keeps the process starts and stops that wait for the waiter beside a terminal, each for the run whose waiter it is,
 * and what each process printed as the waiter reported it.
 */
interface TerminalProcessQueue
{
    /**
     * Whether a start or stop is waiting for the run's waiter.
     */
    public function hasWork(string $runId): bool;

    /**
     * Lends the waiter the work that is due: each piece goes again after a while until the terminal shows it has it, a
     * start once its process lives there or reported its start, a stop once its process no longer lives there.
     *
     * @param  string  $runId
     * @param  list<string>  $liveIds  the processes that live at the terminal
     * @param  list<string>  $startedIds  the processes whose start the terminal reported
     * @return TerminalProcessWorkData
     */
    public function take(string $runId, array $liveIds, array $startedIds): TerminalProcessWorkData;

    /**
     * Lets go of the starts that wait for the run's waiter: nothing starts any more in a run that ended.
     */
    public function dropStarts(string $runId): void;

    /**
     * The processes whose start waits for the run's waiter, sent or not.
     *
     * @param  string  $runId
     * @return list<string>
     */
    public function waitingStartsOf(string $runId): array;

    /**
     * Adds a start for the run's waiter, once for each process.
     */
    public function addStart(string $runId, TerminalProcessStartData $start): void;

    /**
     * Adds a stop of the process for the run's waiter. A start that was never sent only goes away, which gives true:
     * the process then never runs.
     */
    public function addStop(string $runId, string $processId): bool;

    /**
     * Notes that the waiter just saw these processes and parts of shell lines run.
     *
     * @param  list<string>  $ids
     */
    public function noteRunning(array $ids): void;

    /**
     * Whether a waiter saw the process or part of a shell line run a moment ago.
     */
    public function isSeenRunning(string $id): bool;

    /**
     * Keeps the end of what the process printed, as its waiter reported it.
     */
    public function keepOutput(string $processId, string $output): void;

    /**
     * Keeps the most memory the process held until now, as its machine reports it.
     */
    public function keepMemory(string $processId, UsedMemoryData $memory): void;
}
