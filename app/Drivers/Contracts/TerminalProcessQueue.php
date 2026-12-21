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
     * Takes the work waiting for the agent's waiter, so the next take gives only what was added since.
     */
    public function take(string $actorId): TerminalProcessWorkData;

    /**
     * Adds a start for the agent's waiter.
     */
    public function addStart(string $actorId, TerminalProcessStartData $start): void;

    /**
     * Keeps the end of what the process printed, as its waiter reported it.
     */
    public function keepOutput(string $processId, string $output): void;
}
