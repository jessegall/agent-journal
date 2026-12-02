<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\Commands\StopSettledSubagent\StopSettledSubagentCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * The stop of an ended job's child session, queued once the end commits, so stopping its container never holds the
 * change; a stop that fails is tried again by the next sweep.
 */
final class StopSettledSubagentSession implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly string $jobId) {}

    public function handle(JournalCommands $commands): void
    {
        $commands->runAsJournal(
            CommandEntry::DriverWorker,
            'settled subagent',
            new StopSettledSubagentCommand($this->jobId),
        );
    }
}
