<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;

/**
 * Sends an event to every stack that holds a state handling it.
 */
final readonly class DeliverEventToStateStack
{
    public function __construct(
        private StateTypeRegistry $types,
        private StateBuilder $builder,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * Sends the event to the states of the actors that handle it, each acting as its own actor: what a state yields is
     * never done as whoever caused the event.
     */
    public function handle(BusMessage $event): void
    {
        foreach ($this->actorIdsFor($event) as $actorId) {
            $command = new ListenEventCommand($actorId, $event);

            $this->current->actingAs($actorId, fn (): mixed => $this->commands->dispatch($command));
        }
    }

    /**
     * The actors whose stacks get the event: every one holding a state that listens to it from anyone, and for a state
     * that acts only for the actors the event names, only those, when they hold it.
     *
     * @param  BusMessage  $event
     * @return list<string>
     */
    private function actorIdsFor(BusMessage $event): array
    {
        $unbound = [...$this->types->unboundListenersOf($event::class), ...$this->anyEventNamesWaitingFor($event)];
        $actorIds = [];

        if ($unbound !== []) {
            $actorIds = ActorFrame::query()->forTypes($unbound)->distinct()->pluck('actor_id')->all();
        }

        foreach ($this->types->boundListenersOf($event::class) as $name => $properties) {
            $named = self::actorIdsNamedIn($event, $properties);

            if ($named !== []) {
                $holders = ActorFrame::query()->forTypes([$name])->whereIn('actor_id', $named)->distinct()->pluck('actor_id');
                $actorIds = [...$actorIds, ...$holders->all()];
            }
        }

        return array_values(array_unique($actorIds));
    }

    /**
     * The actors the event names in the properties, whether a property holds an id or an optional one.
     *
     * @param  BusMessage  $event
     * @param  list<string>  $properties
     * @return list<string>
     */
    private static function actorIdsNamedIn(BusMessage $event, array $properties): array
    {
        $actorIds = [];

        foreach ($properties as $property) {
            $value = $event->{$property};
            $actorIds = [...$actorIds, ...($value instanceof Option ? iterator_to_array($value, false) : [$value])];
        }

        return array_values(array_unique($actorIds));
    }

    /**
     * The names of the states that answer any event and have something to do for this one, each read once.
     *
     * @param  BusMessage  $event
     * @return list<string>
     */
    private function anyEventNamesWaitingFor(BusMessage $event): array
    {
        $names = [];

        foreach ($this->types->anyEventClasses() as $class) {
            $receiver = $this->builder->buildWithoutActor($class);

            if ($receiver instanceof AnyEventReceiver && $receiver->receivesEvent($event::class)) {
                $names[] = StateTypeRegistry::nameOfClass($class);
            }
        }

        return $names;
    }
}
