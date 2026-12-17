<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Contracts\Process\InvokedProcess;

/**
 * One worker process the turn dispatcher started for one turn, with the round it was started in.
 */
final readonly class TurnWorker
{
    /**
     * The rounds a new worker is counted as taking a ready turn, while it starts and before the queue shows the turn taken.
     */
    private const int CLAIMING_ROUNDS = 4;

    public function __construct(private InvokedProcess $process, private int $startedRound) {}

    /**
     * Whether the worker still runs.
     */
    public function isRunning(): bool
    {
        return $this->process->running();
    }

    /**
     * Whether the worker started so recently that the turn it takes may still show as ready.
     */
    public function isClaiming(int $round): bool
    {
        return $round - $this->startedRound < self::CLAIMING_ROUNDS;
    }

    /**
     * Waits until the worker ends.
     */
    public function waitUntilEnded(): void
    {
        $this->process->wait();
    }
}
