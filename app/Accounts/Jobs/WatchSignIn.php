<?php

declare(strict_types=1);

namespace App\Accounts\Jobs;

use App\Accounts\AccountSignInService;
use App\Accounts\Commands\WatchSignIn\WatchSignInCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Watches a sign-in that runs in a container: each look starts its login, shows its challenge or ends it, and a
 * sign-in that still runs is looked at again a little later, so no worker waits on it.
 */
final class WatchSignIn implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * How long the worker waits between two looks at a running sign-in.
     */
    private const int SECOND_INTERVAL = 2;

    public function __construct(public readonly string $attemptId) {}

    public function handle(AccountSignInService $accounts, JournalCommandDispatcher $commands, Dispatcher $jobs): void
    {
        $isRunning = $accounts->withinAttempt(
            $this->attemptId,
            fn () => $this->observe($accounts, $commands),
        );

        if ($isRunning) {
            $jobs->dispatch(new self($this->attemptId)->delay(self::SECOND_INTERVAL));
        }
    }

    private function observe(AccountSignInService $accounts, JournalCommandDispatcher $commands): bool
    {
        $started = $accounts->prepareContainer($this->attemptId);

        return $commands->runAsJournal(
            CommandEntry::DriverWorker,
            'sign-in watch',
            new WatchSignInCommand($this->attemptId, $started),
        )->get();
    }
}
