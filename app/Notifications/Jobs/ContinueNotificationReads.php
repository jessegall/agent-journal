<?php

declare(strict_types=1);

namespace App\Notifications\Jobs;

use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Notifications\Commands\ContinueNotificationRead\ContinueNotificationReadCommand;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Marks one batch from the recipient's saved watermark.
 */
final class ContinueNotificationReads implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $scopeId) {}

    public function handle(JournalCommands $commands): void
    {
        $commands->runAsJournal(
            CommandEntry::EngineCleanup,
            'continue marking notifications read',
            new ContinueNotificationReadCommand($this->scopeId),
        );
    }
}
