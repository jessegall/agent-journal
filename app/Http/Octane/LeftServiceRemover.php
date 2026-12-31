<?php

declare(strict_types=1);

namespace App\Http\Octane;

use Laravel\Octane\Events\RequestReceived;
use Laravel\Octane\Events\TaskReceived;
use Laravel\Octane\Events\TickReceived;

/**
 * Has each request make its scoped services itself: its app is a copy of that of the server, and so holds every one the
 * server made for its own use, such as for a line it logged as it started.
 */
final readonly class LeftServiceRemover
{
    /**
     * Forgets the scoped services in the app of the request, task or tick that begins.
     */
    public function handle(RequestReceived|TaskReceived|TickReceived $event): void
    {
        $event->sandbox->forgetScopedInstances();
    }
}
