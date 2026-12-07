<?php

declare(strict_types=1);

namespace App\Notifications\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Notifications\Commands\ContinueMarkingNotificationsRead\ContinueMarkingNotificationsReadCommand;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Marks one batch from the recipient's saved watermark.
 */
final class ContinueMarkingNotificationsRead implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $scopeId) {}

    public function handle(JournalCommandDispatcher $commands): void
    {
        $commands->runAsJournal(
            CommandEntry::EngineCleanup,
            'continue marking notifications read',
            new ContinueMarkingNotificationsReadCommand($this->scopeId),
        );
    }
}
