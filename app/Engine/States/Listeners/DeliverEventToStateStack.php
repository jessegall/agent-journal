<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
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
    public function __construct(
        private StateTypeRegistry $types,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * Sends the event to the states of the actors that handle it, each acting as its own actor: what a state yields is
     * never done as whoever caused the event.
     */
    public function handle(BusMessage $event): void
    {
        $listeners = $this->types->stateNamesListeningTo($event::class);

        if ($listeners === []) {
            return;
        }

        $actorIds = ActorFrame::query()->ofTypes($listeners)->pluck('actor_id')->unique();

        foreach ($actorIds as $actorId) {
            $command = new ListenEventCommand($actorId, $event);

            $this->current->actingAs($actorId, fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
