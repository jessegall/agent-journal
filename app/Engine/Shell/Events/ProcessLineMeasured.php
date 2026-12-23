<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Shell\Data\QueuedAgentData;
use App\Engine\Shell\Data\RunningProcessData;

/**
 * Several agents wait in line for a place to run a process, as measured now. It changes no process by itself, so no page
 * reads one again for it.
 */
final readonly class ProcessLineMeasured implements BusMessage
{
    /**
     * @param  list<QueuedAgentData>  $waiting  each agent once, the longest wait first
     * @param  list<RunningProcessData>  $running  what holds the places
     */
    public function __construct(public array $waiting, public array $running) {}
}
