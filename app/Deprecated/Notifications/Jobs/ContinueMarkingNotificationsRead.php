<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Notifications\Commands\ContinueMarkingNotificationsRead\ContinueMarkingNotificationsReadCommand;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Marks one batch from the recipient's saved watermark.
 *
 * @deprecated
 */
final class ContinueMarkingNotificationsRead implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $scopeId) {}

    public function handle(JournalCommandDispatcher $commands): void
    {
        $commands->run('continue marking notifications read', new ContinueMarkingNotificationsReadCommand($this->scopeId));
    }
}
