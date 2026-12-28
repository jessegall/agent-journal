<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Options\Option;
use Domain\Automation\Jobs\StartSaidAutomations;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Has a worker look for the automations that wait for the words of an event, so nobody who writes waits for that; no
 * worker looks while none waits for any words.
 */
#[Scoped]
final readonly class LookForSaidWords implements EventJobSource
{
    public function __construct(
        private EventSourceRegistry $sources,
        private SaidWordsCache $waiting,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        return Option::when(
            $this->isAwaited($event),
            static fn (): StartSaidAutomations => new StartSaidAutomations($event),
        );
    }

    /**
     * Whether the event has words while an automation waits for any.
     */
    private function isAwaited(BusMessage $event): bool
    {
        return $this->sources->carriesWords($event) && $this->waiting->isAnyWaiting();
    }
}
