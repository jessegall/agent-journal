<?php

declare(strict_types=1);

namespace App\Inboxes\Listeners;

use App\Actors\Enums\ActorAbility;
use App\Bus\Contracts\Events\Listener;
use App\Http\Events\InboxAccessEnded;
use App\Inboxes\Events\InboxLeft;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * A user who leaves an inbox is told at once, so an open page drops it.
 */
final readonly class NotifyInboxAccessEnded implements Listener
{
    public function __construct(private Dispatcher $events) {}

    public function handle(InboxLeft $event): Generator
    {
        if (ActorAbility::UsesInboxInBrowser->isHeldBy($event->actor)) {
            yield new InboxAccessEnded($event->actor->id, $event->inboxId);
        }
    }
}
