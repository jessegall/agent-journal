<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Models\Actor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\States\Listeners\DeliverEventToStateStack;
use App\Engine\States\Listeners\RootStatePusher;
use App\Engine\States\Listeners\StaleCardMarker;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends every bus event to the actors whose states handle it, marks the cards an event makes stale, and pushes the root
 * states when an actor is created.
 */
final readonly class StateEventListener
{
    /**
     * Registers the listeners that send events to states and push root states.
     */
    public function registerOn(Dispatcher $events): void
    {
        $events->listen(BusMessage::class, RequestContainerListener::for(StaleCardMarker::class));
        $events->listen(BusMessage::class, RequestContainerListener::for(DeliverEventToStateStack::class));

        $events->listen('eloquent.created: '.Actor::class, RequestContainerListener::for(RootStatePusher::class));
    }
}
