<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Jobs\StartEventAutomations;
use Domain\Automation\Jobs\StartMomentAutomations;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Schedules matching when an installed trigger waits for the event.
 */
#[Scoped]
final readonly class LookForEventTriggers implements EventJobSource
{
    public function __construct(private AutomationTriggers $triggers, private WaitingMomentsCache $moments) {}

    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        if ($this->triggers->keysFor($event) !== []) {
            return new Some(new StartEventAutomations($event));
        }

        return Option::when(
            $this->moments->waitingAmong($this->triggers->agentKeysFor($event)) !== [],
            static fn (): StartMomentAutomations => new StartMomentAutomations($event),
        );
    }
}
