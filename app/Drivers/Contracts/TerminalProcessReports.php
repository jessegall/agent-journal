<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Engine\Shell\Data\UsedMemoryData;

/**
 * Keeps what the waiter beside a terminal reports of the processes it runs.
 */
interface TerminalProcessReports
{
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
