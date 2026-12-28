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
    public function __construct(private InvokedProcess $process, private CarbonImmutable $startedAt) {}

    /**
     * Whether the worker still runs.
     */
    public function isRunning(): bool
    {
        return $this->process->running();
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
