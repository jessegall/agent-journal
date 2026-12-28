<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     *
     * @param  string  $processId
     * @param  string  $output
     * @param  Option<int>  $size  how many bytes it printed until the end of this; none for a waiter that adds nothing
     */
    public function keepOutput(string $processId, string $output, Option $size = new None()): void;

    /**
     * Puts new output behind what is kept, and gives false when that does not end at the place where the new begins.
     */
    public function addOutput(string $processId, string $output, int $from): bool;

    /**
     * The end of what the process printed as its waiter last reported it; none while it printed nothing.
     *
     * @param  string  $processId
     * @return Option<string>
     */
    public function outputOf(string $processId): Option;

    /**
     * Keeps the most memory the process held until now, as its machine reports it.
     */
    public function keepMemory(string $processId, UsedMemoryData $memory): void;
}
