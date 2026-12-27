<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Illuminate\Http\Request;

/**
 * Takes the process work that waits for the waiter of a run.
 */
final readonly class ProcessWorkTaker
{
    public function __construct(private TerminalProcessQueue $queue, private LostProcesses $lost) {}

    /**
     * Lends the waiter only the changes it has yet to acknowledge.
     */
    public function takeFor(DriverRunContract $run, Request $request): TerminalProcessWorkData
    {
        $starts = $this->queue->waitingStartsOf($run->id);
        $started = $this->lost->startedAmong($starts);
        $live = $this->lost->liveIdsIn($request)->getOrElse([]);

        return $this->queue->take($run->id, $live, $started);
    }
}
