<?php

declare(strict_types=1);

namespace App\Projects\Listeners;

use App\Accounts\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Contracts\Events\Listener;
use App\Events\Connections\ProjectImportRequested;
use App\Projects\Commands\StartProjectClone\StartProjectCloneCommand;

/**
 * Once an import is reserved or tried again, has its journal host clone the repository for that attempt.
 */
final readonly class CloneProject implements Listener
{
    private const string TRUSTED_ENTRY = 'project imports';

    public function __construct(private JournalCommands $commands) {}

    public function handle(ProjectImportRequested $fact): void
    {
        $this->commands->runAsJournal(
            CommandEntry::HostControl,
            self::TRUSTED_ENTRY,
            new StartProjectCloneCommand($fact->importId, $fact->attempt),
        );
    }
}
