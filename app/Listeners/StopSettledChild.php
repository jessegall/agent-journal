<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Commands\StopSettledSubagent\StopSettledSubagentCommand;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Contracts\Events\Listener;
use App\Events\Agents\SubagentJobSettled;

/**
 * Once a job's end commits, the child's session bound to it stops.
 */
final readonly class StopSettledChild implements Listener
{
    public function __construct(private JournalCommands $commands) {}

    public function handle(SubagentJobSettled $event): void
    {
        $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'settled subagent',
            new StopSettledSubagentCommand($event->jobId),
        );
    }
}
