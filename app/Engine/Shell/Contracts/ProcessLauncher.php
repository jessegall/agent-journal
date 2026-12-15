<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Shell\ProcessStartOptions;

/**
 * Starts, reads and stops the processes that run in an agent's container beside its turns.
 */
interface ProcessLauncher
{
    /**
     * Whether the actor has a container a process can run in.
     */
    public function canStartFor(string $actorId): bool;

    /**
     * Starts the process in the agent's container, and gives whether the container was there to start it.
     */
    public function start(ProcessStartOptions $start): bool;

    /**
     * The end of what the process printed so far; empty when it printed nothing.
     */
    public function outputOf(string $actorId, string $processId): string;

    /**
     * Ends the process with everything it started; nothing when it runs no more.
     */
    public function stop(string $actorId, string $processId): void;
}
