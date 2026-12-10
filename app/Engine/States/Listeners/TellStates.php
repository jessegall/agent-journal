<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\States\Commands\HearEvent\HearEventCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypes;

/**
 * Brings an event to every stack holding a state that hears it.
 */
final readonly class TellStates
{
    public function __construct(private StateTypes $types, private CommandBus $commands) {}

    /**
     * Tells the states of the actors that hear the event.
     */
    public function handle(BusMessage $event): void
    {
        $hearers = $this->types->hearersOf($event::class);

        if ($hearers === []) {
            return;
        }

        foreach (ActorFrame::actorsHolding($hearers) as $actorId) {
            $this->commands->dispatch(new HearEventCommand($actorId, $event));
        }
    }
}
