<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\Commands\WatchTurn\WatchTurnCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Looks at a session's turn every few seconds until its container exits, so the agent's status shows when it is done.
 */
final class WatchTurn implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * How long the worker waits between two looks at a running turn.
     */
    private const int SECOND_INTERVAL = 2;

    public function __construct(public readonly string $sessionId, public readonly string $turnId) {}

    public function handle(JournalCommandDispatcher $commands, Dispatcher $jobs): void
    {
        $isRunning = $commands->runAsJournal(
            CommandEntry::DriverWorker,
            'turn watch',
            new WatchTurnCommand($this->sessionId, $this->turnId),
        )->get();

        if ($isRunning) {
            $jobs->dispatch(new self($this->sessionId, $this->turnId)->delay(self::SECOND_INTERVAL));
        }
    }
}
