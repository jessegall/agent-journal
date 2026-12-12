<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;

/**
 * Sends an event to every stack that holds a state handling it.
 */
final readonly class DeliverEventToStateStack
{
    public function __construct(private StateTypeRegistry $types, private CommandBus $commands) {}

    /**
     * Sends the event to the states of the actors that handle it.
     */
    public function handle(BusMessage $event): void
    {
        $listeners = $this->types->stateNamesListeningTo($event::class);

        if ($listeners === []) {
            return;
        }

        foreach (ActorFrame::actorIdsHolding($listeners) as $actorId) {
            $this->commands->dispatch(new ListenEventCommand($actorId, $event));
        }
    }
}
