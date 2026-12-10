<?php

declare(strict_types=1);

namespace App\Accounts\Jobs;

use App\Accounts\Commands\CleanSignIn\CleanSignInCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Removes the login container and files that no account or running session uses.
 *
 * @deprecated
 */
final class CleanSignIn implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $attemptId) {}

    public function handle(JournalCommandDispatcher $commands): void
    {
        $commands->run('sign-in cleanup', new CleanSignInCommand($this->attemptId));
    }
}
