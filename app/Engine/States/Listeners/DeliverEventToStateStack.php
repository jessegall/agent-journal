<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\SelectiveListener;
use App\Engine\Options\Option;
use App\Engine\States\AnyEventStateReader;
use App\Engine\States\Commands\RestoreRootStates\RestoreRootStatesCommand;
use App\Engine\States\Contracts\OneStackEvent;
use App\Engine\States\EventDelivery;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Sends an event to every stack that holds a state handling it.
 */
#[Scoped]
final readonly class DeliverEventToStateStack implements SelectiveListener
{
    public function __construct(
        private StateTypeRegistry $types,
        private AnyEventStateReader $anyEventStates,
        private EventDelivery $delivery,
        private CommandBus $commands,
    ) {}

    /**
     * Sends the event to the states of the actors that handle it, unless the states it is for had it already.
     */
    public function handle(BusMessage $event): void
    {
        if ($event instanceof OneStackEvent && $event->isWalked) {
            return;
        }

        foreach ($this->actorIdsFor($event) as $actorId) {
            $this->delivery->toHolder($actorId, $event);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actsOn(string $event): bool
    {
        return $this->types->boundListenersOf($event) !== []
            || $this->types->unboundListenersOf($event) !== []
            || $this->anyEventStates->namesWaitingFor($event) !== [];
    }

    /**
     * The actors whose stacks get the event: every one holding a state that listens to it from anyone, and for a state
     * that acts only for the actors the event names, only those, when they hold it. An event stored before it named its
     * actors goes to every holder.
     *
     * @param  BusMessage  $event
     * @return list<string>
     */
    private function actorIdsFor(BusMessage $event): array
    {
        $bound = $this->types->boundListenersOf($event::class);
        $named = array_filter($bound, self::hasProperties($event, ?));

        $unbound = [
            ...$this->types->unboundListenersOf($event::class),
            ...$this->anyEventStates->namesWaitingFor($event::class),
            ...array_keys(array_diff_key($bound, $named)),
        ];

        $actorIds = [];

        if ($unbound !== []) {
            $actorIds = ActorFrame::query()
                ->forTypes($unbound)
                ->distinct()
                ->select('actor_id')
                ->orderBy('actor_id')
                ->inParts()
                ->pluck('actor_id')
                ->all();
        }

        $namedIds = array_filter(array_map(self::actorIdsNamedIn($event, ?), $named));

        return array_values(array_unique([...$actorIds, ...$this->holdersAmong($namedIds)]));
    }

    /**
     * The actors named for a state that hold it, asked for all the states at once. One whose stack was cleared gets its
     * roots back and counts as a holder.
     *
     * @param  array<string, list<string>>  $namedIds  by the name of the state
     * @return list<string>
     */
    private function holdersAmong(array $namedIds): array
    {
        if ($namedIds === []) {
            return [];
        }

        $frames = ActorFrame::query()
            ->forTypes([...array_keys($namedIds), ActorFrame::CLEARED])
            ->forActors(array_values(array_unique(array_merge(...array_values($namedIds)))))
            ->get(['actor_id', 'type']);

        [$cleared, $held] = $frames->partition(static fn (ActorFrame $frame): bool => $frame->isCleared());

        foreach ($cleared as $frame) {
            $this->commands->dispatch(new RestoreRootStatesCommand($frame->actor_id));
        }

        $named = $held->filter(
            static fn (ActorFrame $frame): bool => in_array($frame->actor_id, $namedIds[$frame->type], true),
        );

        // Merged by place: a collection of models merges by their ids, which were not read.
        return $named->toBase()
            ->merge($cleared->all())
            ->map(static fn (ActorFrame $frame): string => $frame->actor_id)
            ->values()
            ->all();
    }

    /**
     * Whether the event has a value in each of the properties; one stored before a property was added has none there.
     *
     * @param  BusMessage  $event
     * @param  list<string>  $properties
     * @return bool
     */
    private static function hasProperties(BusMessage $event, array $properties): bool
    {
        return array_all($properties, static fn (string $property): bool => isset($event->{$property}));
    }

    /**
     * The actors the event names in the properties, whether a property holds an id, an optional one or a list.
     *
     * @param  BusMessage  $event
     * @param  list<string>  $properties
     * @return list<string>
     */
    private static function actorIdsNamedIn(BusMessage $event, array $properties): array
    {
        $actorIds = [];

        foreach ($properties as $property) {
            $actorIds = [...$actorIds, ...self::actorIdsIn($event->{$property})];
        }

        return array_values(array_unique($actorIds));
    }

    /**
     * The actors in the value of one property.
     *
     * @param  string|list<string>|Option<string>  $value
     * @return list<string>
     */
    private static function actorIdsIn(string|array|Option $value): array
    {
        if ($value instanceof Option) {
            return iterator_to_array($value, false);
        }

        return (array) $value;
    }
}
