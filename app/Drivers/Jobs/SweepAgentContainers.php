<?php

declare(strict_types=1);

namespace App\Drivers\Jobs;

use App\Drivers\AgentContainerSweeper;
use App\Engine\Bus\Contracts\BusMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Has the containers of agents end what no command uses, apart from the clock: right after a start of the journal.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final class SweepAgentContainers implements BusMessage, ShouldQueue
{
    /**
     * Runs one round.
     */
    public function handle(AgentContainerSweeper $sweeper): void
    {
        $sweeper();
    }
}
