<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Drivers\DriverWorkSignals;
use Domain\Core\Agents\Events\AgentUpdated;

/**
 * Has the terminal of an agent look for work at once when its model or effort was chosen in the journal.
 */
final readonly class SignalChosenSettings
{
    public function __construct(private DriverWorkSignals $signals) {}

    /**
     * Signals the open terminal of the updated agent.
     */
    public function handle(AgentUpdated $event): void
    {
        $this->signals->changedForActor($event->actorId);
    }
}
