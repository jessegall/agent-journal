<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Options\Option;
use Domain\Automation\Jobs\StartSaidAutomations;
use Override;

/**
 * Has a worker look for the automations that wait for the words of an event, so nobody who writes waits for that.
 */
final readonly class LookForSaidWords implements EventJobSource
{
    public function __construct(private EventSourceRegistry $sources) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        return Option::when(
            $this->sources->carriesWords($event),
            static fn (): StartSaidAutomations => new StartSaidAutomations($event),
        );
    }
}
