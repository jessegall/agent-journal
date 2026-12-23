<?php

declare(strict_types=1);

namespace Domain\Automation\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\EventSourceRegistry;
use Domain\Automation\Jobs\StartSaidAutomations;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has a worker look for the automations that wait for the words of an event, so nobody who writes waits for that.
 */
final readonly class LookForSaidWords
{
    public function __construct(private EventSourceRegistry $sources, private Dispatcher $jobs) {}

    /**
     * Queues the search for an event whose facts others may read.
     */
    public function handle(BusMessage $event): void
    {
        if ($this->sources->knows($event)) {
            $this->jobs->dispatch(new StartSaidAutomations($event));
        }
    }
}
