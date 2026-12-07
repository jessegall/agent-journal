<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Jobs;

use App\Projects\Project\Routines\ProjectCommandService;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

final class WatchProjectCommand implements ShouldQueueAfterCommit
{
    use Queueable;

    private const int POLL_SECONDS = 2;

    public function __construct(public readonly string $runId) {}

    public function handle(ProjectCommandService $commands, Dispatcher $jobs): void
    {
        if (! $commands->isEnabled()) {
            return;
        }

        if (! $commands->poll($this->runId)) {
            return;
        }

        $nextPoll = new self($this->runId)->delay(self::POLL_SECONDS);
        $jobs->dispatch($nextPoll);
    }
}
