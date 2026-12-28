<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Shell\ProcessSupervisor;

/**
 * Ends the process of a shell line that was asked to end, once the last of its segments stopped.
 */
final readonly class EndStoppedLine implements Job
{
    /**
     * @param  list<string>  $endingCallIds  the calls of the lines that were asked to end
     */
    public function __construct(public array $endingCallIds) {}

    /**
     * Looks at the process of each line that was asked to end; for any other line it does nothing.
     */
    public function handle(ProcessSupervisor $supervisor): void
    {
        foreach ($this->endingCallIds as $callId) {
            $supervisor->superviseStopIn($callId);
        }
    }
}
