<?php

declare(strict_types=1);

namespace App\Accounts\Jobs;

use App\Accounts\AccountSignInService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Removes the login container and files that no account or running session uses.
 */
final class CleanSignIn implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $attemptId) {}

    public function handle(AccountSignInService $accounts): void
    {
        $accounts->cleanup($this->attemptId);
    }
}
