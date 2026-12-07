<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Http\Events\ProtectedViewInvalidated;
use App\Messages\Events\NotificationsCancelled;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Notifies a user's open tabs that receipts were taken from them, so they drop what they show before reading again; an
 * agent has no browser to notify.
 */
final readonly class NotifyReceiptsCancelled implements Listener
{
    public function __construct(private Dispatcher $events) {}

    /**
     * Signals the recipient's own view channel; only a signed-in browser joins one, so a recipient without a view
     * receives nothing.
     */
    public function handle(NotificationsCancelled $fact): void
    {
        $this->events->dispatch(new ProtectedViewInvalidated([$fact->recipient->id]));
    }
}
