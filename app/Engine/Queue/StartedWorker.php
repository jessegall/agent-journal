<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use App\Engine\Shell\FreeMemoryReader;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Process\InvokedProcess;

/**
 * One queue worker started for a line that had work, with the moment it started.
 */
final readonly class StartedWorker
{
    /**
     * How long a worker may take to claim its job after it started.
     */
    private const int STARTING_SECONDS = 10;

    public function __construct(private InvokedProcess $process, private CarbonImmutable $startedAt) {}

    /**
     * Whether the worker still runs.
     */
    public function isRunning(): bool
    {
        return $this->process->running();
    }

    /**
     * Whether the worker started so recently that its work has not taken its memory yet.
     */
    public function isGrowing(): bool
    {
        return $this->startedAt->isAfter(CarbonImmutable::now()->subSeconds(FreeMemoryReader::GROWING_SECONDS));
    }

    /**
     * Whether the worker started so recently that it may not have claimed its job yet.
     */
    public function isStarting(): bool
    {
        return $this->startedAt->isAfter(CarbonImmutable::now()->subSeconds(self::STARTING_SECONDS));
    }

    /**
     * Lets the worker finish the job it has, after which it ends.
     */
    public function finish(): void
    {
        $this->process->signal(SIGTERM);
    }

    /**
     * Breaks the worker off in the middle of its job. It is killed, as one that is asked to stop first ends its job.
     */
    public function breakOff(): void
    {
        $this->process->signal(SIGKILL);
    }
}
