<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\States\Listeners\DeliverEventToStateStack;
use App\Engine\States\Listeners\RootStatePusher;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends every bus event to the actors whose states handle it, and pushes the root states when an actor is created.
 */
final readonly class StateEventListener
{
    public function __construct(private StateTypeRegistry $types) {}

    /**
     * Registers the listeners that send events to states and push root states.
     */
    public function registerOn(Dispatcher $events): void
    {
        $events->listen(BusMessage::class, RequestContainerListener::for(DeliverEventToStateStack::class));

        foreach ($this->types->actorTypes() as $actorType) {
            $events->listen("eloquent.created: {$actorType}", RequestContainerListener::for(RootStatePusher::class));
        }
    }
}
