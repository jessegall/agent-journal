<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Events\Listener;
use App\Contracts\Events\UserScopedFact;
use App\Events\Web\PageChanged;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Turns each committed fact about one user's own rows into a page change for that user alone.
 */
final readonly class BroadcastOwnPageChange implements Listener
{
    public function __construct(private Dispatcher $events) {}

    public function handle(UserScopedFact $fact): void
    {
        $this->events->dispatch(new PageChanged([$fact->ownerId]));
    }
}
