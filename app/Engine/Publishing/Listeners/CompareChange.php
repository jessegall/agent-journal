<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Publishing\Contracts\OneAgentChange;
use App\Engine\Publishing\Jobs\CompareAgentPublication;
use App\Engine\Publishing\Jobs\CompareEachPublication;

/**
 * Queues the comparison of the agents' files with their version in use after a change of what agents get.
 */
final readonly class CompareChange
{
    /**
     * Queues the job, so the request that changed something does not wait for it: for the agent the event names, else for
     * each agent.
     */
    public function handle(BusMessage $event): void
    {
        if ($event instanceof OneAgentChange) {
            CompareAgentPublication::dispatch($event->actorId);

            return;
        }

        CompareEachPublication::dispatch();
    }
}
