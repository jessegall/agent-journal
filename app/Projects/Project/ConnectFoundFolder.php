<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

final class ConnectFoundFolder implements ShouldQueueAfterCommit
{
    use Queueable;

    public const string ENTRY = 'connect the chosen folder';

    public int $tries = 18;

    public function __construct(public readonly string $exportId, public readonly string $label) {}

    public function handle(ProjectExportCatalogue $exports, JournalCommandDispatcher $commands): void
    {
        if ($exports->find($this->exportId)->isEmpty()) {
            $this->release(10);

            return;
        }

        $commands->runAsJournal(
            CommandEntry::DriverWorker,
            self::ENTRY,
            new ConnectProjectFolderCommand($this->exportId, $this->label),
        );
    }
}
