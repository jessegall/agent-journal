<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Shell\Events\LineSegmentsStopped;
use App\Engine\Shell\ProcessSupervisor;

/**
 * Ends the process of a shell line that was asked to end, once the last of its segments stopped.
 */
final readonly class EndStoppedLine
{
    public function __construct(private ProcessSupervisor $supervisor) {}

    /**
     * Looks at the process of each line that was asked to end; for any other line it does nothing.
     */
    public function handle(LineSegmentsStopped $stopped): void
    {
        foreach ($stopped->endingCallIds as $callId) {
            $this->supervisor->superviseStopIn($callId);
        }
    }
}
