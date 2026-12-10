<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Domains\RequestContainerListener;
use App\Engine\States\Listeners\PushRootStates;
use App\Engine\States\Listeners\TellStates;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Listens for what the states hear: every event some state answers, and the making of every actor type with roots.
 */
final readonly class StateListeners
{
    public function __construct(private StateTypes $types) {}

    public function listenOn(Dispatcher $events): void
    {
        foreach ($this->types->events() as $event) {
            $events->listen($event, new RequestContainerListener(TellStates::class));
        }

        foreach ($this->types->actorTypes() as $actorType) {
            $events->listen("eloquent.created: {$actorType}", new RequestContainerListener(PushRootStates::class));
        }
    }
}
