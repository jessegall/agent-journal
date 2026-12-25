<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Shell\FreeMemoryReader;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Process\InvokedProcess;

/**
 * One worker process the turn dispatcher started for one turn, with the round it was started in.
 */
final readonly class TurnWorker
{
    /**
     * The rounds a new worker is counted as taking a ready turn, while it starts and before the queue shows the turn taken.
     */
    public const int CLAIMING_ROUNDS = 4;

    public function __construct(
        private InvokedProcess $process,
        private int $startedRound,
        private CarbonImmutable $startedAt,
    ) {}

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
     * Whether the worker started so recently that its agent has not taken its memory yet.
     */
    public function isGrowing(): bool
    {
        return $this->startedAt->isAfter(CarbonImmutable::now()->subSeconds(FreeMemoryReader::GROWING_SECONDS));
    }

    /**
     * Breaks the worker off in the middle of its turn. It is killed, as a worker that is asked to stop first ends its turn.
     */
    public function breakOff(): void
    {
        $this->process->signal(SIGKILL);
    }
}
