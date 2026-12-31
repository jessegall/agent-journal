<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Events\UntakenNewsDue;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Says that the time came to look whether an agent took its news, queued to run when it does.
 */
final class LookForUntakenNews implements BusMessage, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $actorId,
        public readonly CarbonImmutable $dueAt,
    ) {}

    /**
     * Raises that the time came.
     */
    public function handle(Dispatcher $events): void
    {
        // A queue that runs work at once looks too early, so no state has to be asked about it.
        if (CarbonImmutable::now()->isBefore($this->dueAt)) {
            return;
        }

        $events->dispatch(new UntakenNewsDue($this->actorId, $this->dueAt));
    }
}
