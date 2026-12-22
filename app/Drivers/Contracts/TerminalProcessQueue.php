<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Drivers\Data\TerminalProcessStartData;
use App\Drivers\Data\TerminalProcessWorkData;

/**
 * Keeps in the cache the process starts and stops that wait for the waiter beside an agent's terminal, and what each
 * process printed as the waiter reported it.
 */
interface TerminalProcessQueue
{
    /**
     * Whether a start or stop is waiting for the agent's terminal.
     */
    public function hasWork(string $actorId): bool;

    /**
     * Lends the waiter the work that is due: each piece goes again after a while until the terminal shows it has it, a
     * start once its process lives there or reported its start, a stop once its process no longer lives there.
     *
     * @param  string  $actorId
     * @param  list<string>  $liveIds  the processes that live at the terminal
     * @param  list<string>  $startedIds  the processes whose start the terminal reported
     * @return TerminalProcessWorkData
     */
    public function take(string $actorId, array $liveIds, array $startedIds): TerminalProcessWorkData;

    /**
     * The processes whose start waits for the agent's terminal, sent or not.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function waitingStartsOf(string $actorId): array;

    /**
     * Adds a start for the agent's waiter.
     */
    public function addStart(string $actorId, TerminalProcessStartData $start): void;

    /**
     * Keeps the end of what the process printed, as its waiter reported it.
     */
    public function keepOutput(string $processId, string $output): void;
}
