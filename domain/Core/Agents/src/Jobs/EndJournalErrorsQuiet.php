<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Events\JournalErrorsQuietEnded;
use Domain\Core\Agents\Support\JournalErrorTelling;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Says that the time in which an agent hears nothing more of errors is over, queued to run when it is.
 */
final class EndJournalErrorsQuiet implements BusMessage, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $actorId) {}

    /**
     * Raises that the quiet time ended.
     */
    public function handle(Dispatcher $events, JournalErrorTelling $telling): void
    {
        $telling->during(fn (): mixed => $events->dispatch(new JournalErrorsQuietEnded($this->actorId)));
    }
}
