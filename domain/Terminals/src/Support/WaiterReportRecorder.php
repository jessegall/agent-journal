<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Contracts\DriverRunContract;
use Illuminate\Http\Request;

/**
 * Records what a waiter reports about its machine with a request: what still runs, what it used, the memory and a low
 * priority.
 */
final readonly class WaiterReportRecorder
{
    public function __construct(
        private LostProcesses $lost,
        private ProcessorTimeRecorder $times,
        private MachineMemoryRecorder $memory,
        private LowPriorityRecorder $priority,
    ) {}

    /**
     * Records the report in the request of the run's waiter; a request from an older bundle may hold none.
     */
    public function record(DriverRunContract $run, Request $request): void
    {
        $this->lost->endFor($run->id, $request);

        $this->times->record($run->actorId, $request);
        $this->memory->record($run->actorId, $request);
        $this->priority->record($run, $request);
    }
}
