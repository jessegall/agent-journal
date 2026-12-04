<?php

declare(strict_types=1);

namespace App\Sessions\Jobs;

use App\Agents\AgentStopService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Stops the driver after departure commits and settles the same session.
 */
final class StopDepartingSession implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $sessionId) {}

    public function handle(AgentStopService $stops): void
    {
        $stops->finish($this->sessionId);
    }
}
