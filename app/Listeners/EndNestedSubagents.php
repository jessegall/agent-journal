<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Commands\EndNestedSubagents\EndNestedSubagentsCommand;
use App\Bus\Contracts\RequestKey;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Contracts\Events\Listener;
use App\Events\Agents\SubagentJobSettled;

/**
 * Ends the jobs delegated under a job once it ended.
 */
final readonly class EndNestedSubagents implements Listener
{
    public function __construct(private JournalCommands $commands, private RequestKey $keys) {}

    public function handle(SubagentJobSettled $event): void
    {
        $this->keys->forPart("subagent-drain-{$event->jobId}", fn () => $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'subagent drain',
            new EndNestedSubagentsCommand($event->jobId),
        ));
    }
}
