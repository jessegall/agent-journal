<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Listeners;

use App\Agents\Events\SessionDepartureRequested;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Sessions\Jobs\StopDepartingSession;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Queues the stop of a session's driver once the request for it to leave is committed.
 *
 * @deprecated
 */
final readonly class QueueSessionStop implements Listener
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(SessionDepartureRequested $event): void
    {
        $this->jobs->dispatch(new StopDepartingSession($event->sessionId));
    }
}
