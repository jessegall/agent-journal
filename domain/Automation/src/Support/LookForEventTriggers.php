<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Options\Option;
use Domain\Automation\Jobs\StartEventAutomations;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Schedules matching when an installed trigger waits for the event.
 */
#[Scoped]
final readonly class LookForEventTriggers implements EventJobSource
{
    public function __construct(private TriggerRegistry $triggers) {}

    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        return Option::when(
            $this->triggers->keysFor($event) !== [],
            static fn (): StartEventAutomations => new StartEventAutomations($event),
        );
    }
}
