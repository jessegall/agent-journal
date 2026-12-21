<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Drivers\Data\TerminalProcessWorkData;
use App\Drivers\Data\TerminalSubagentStartData;

/**
 * Keeps in the cache the process starts and stops and the subagents that wait for the waiter beside an agent's terminal, and what each
 * process printed as the waiter reported it.
 */
interface TerminalProcessQueue
{
    /**
     * Takes the work waiting for the agent's waiter, so the next take gives only what was added since.
     */
    public function take(string $actorId): TerminalProcessWorkData;

    /**
     * Has the waiter beside the parent's terminal start the subagent.
     */
    public function addSubagent(string $parentActorId, TerminalSubagentStartData $subagent): void;

    /**
     * Keeps the end of what the process printed, as its waiter reported it.
     */
    public function keepOutput(string $processId, string $output): void;
}
