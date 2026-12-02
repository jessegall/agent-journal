<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\Commands\OpenSubagentSession\OpenSubagentSessionCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * The session start of a delegated job's child, queued once its admission commits; a start that fails leaves the job
 * and its brief as they were, and the next sweep tries it again.
 */
final class OpenSubagentSession implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly string $jobId) {}

    public function handle(JournalCommands $commands): void
    {
        $commands->runAsJournal(
            CommandEntry::DriverWorker,
            'session run',
            new OpenSubagentSessionCommand($this->jobId),
        );
    }
}
