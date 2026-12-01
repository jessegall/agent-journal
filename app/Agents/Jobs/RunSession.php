<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\Commands\RunSession\RunSessionCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * One run of an agent's live session, queued once the change that asked for it commits, so building the driver's image
 * and starting its container never hold a request.
 */
final class RunSession implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $agentId, public readonly string $prompt) {}

    public function handle(JournalCommands $commands): void
    {
        $commands->runAsJournal(
            CommandEntry::DriverWorker,
            'session run',
            new RunSessionCommand($this->agentId, $this->prompt),
        );
    }
}
