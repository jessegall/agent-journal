<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Commands\DeliverSubagentOutcome\DeliverSubagentOutcomeCommand;
use App\Bus\Contracts\RequestKey;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Contracts\Events\Listener;
use App\Events\Agents\SubagentJobSettled;

/**
 * Once a job's end commits, its parent's issuing session is told.
 */
final readonly class NotifySubagentParent implements Listener
{
    public function __construct(private JournalCommands $commands, private RequestKey $keys) {}

    public function handle(SubagentJobSettled $event): void
    {
        $this->keys->forPart("subagent-outcome-{$event->jobId}", fn () => $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'subagent outcome',
            new DeliverSubagentOutcomeCommand($event->jobId),
        ));
    }
}
