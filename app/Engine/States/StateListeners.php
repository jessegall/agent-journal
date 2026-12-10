<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\States\Listeners\PushRootStates;
use App\Engine\States\Listeners\TellStates;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Listens for what the states hear: every bus event, told to the stacks whose states hear it, and the making of every
 * actor type with roots.
 */
final readonly class StateListeners
{
    public function __construct(private StateTypes $types) {}

    /**
     * Registers the listeners that tell states about events and push root states.
     */
    public function listenOn(Dispatcher $events): void
    {
        $events->listen(BusMessage::class, new RequestContainerListener(TellStates::class));

        foreach ($this->types->actorTypes() as $actorType) {
            $events->listen("eloquent.created: {$actorType}", new RequestContainerListener(PushRootStates::class));
        }
    }
}
