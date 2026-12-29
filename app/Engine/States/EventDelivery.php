<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Illuminate\Container\Attributes\Scoped;

/**
 * Brings an event to the states of one actor. What a state then yields is done as that actor, never as whoever caused
 * the event.
 */
#[Scoped]
final readonly class EventDelivery
{
    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

    /**
     * Brings the event to an actor whose stack holds a state for it.
     */
    public function toHolder(string $actorId, BusMessage $event): void
    {
        $this->deliver(new ListenEventCommand($actorId, $event));
    }

    /**
     * Brings the event to an actor that must get it. One whose stack was cleared, or that lacks a root state, gets its
     * root states first.
     */
    public function toActor(string $actorId, BusMessage $event): void
    {
        $this->deliver(new ListenEventCommand($actorId, $event, restoresRoots: true));
    }

    /**
     * Delivers the event under the identity of the actor receiving it.
     */
    private function deliver(ListenEventCommand $command): void
    {
        $this->current->actingAs($command->actorId, fn (): mixed => $this->commands->dispatch($command));
    }
}
