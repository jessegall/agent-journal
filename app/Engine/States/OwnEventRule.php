<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Contracts\OneStackEvent;
use Illuminate\Container\Attributes\Singleton;

/**
 * Says which events only the states of the actor they name act on.
 */
#[Singleton]
final class OwnEventRule
{
    /**
     * The one property of the event that may name an actor.
     */
    private const array ACTOR_PROPERTIES = ['actorId'];

    /**
     * Whether each event asked about so far is one that states take only for the actor it names, by its class.
     *
     * @var array<class-string, bool>
     */
    private array $naming = [];

    public function __construct(
        private readonly StateTypeRegistry $types,
        private readonly AnyEventStateReader $anyEventStates,
    ) {}

    /**
     * Whether no state of another actor acts on events of the class.
     *
     * @param  class-string<OneStackEvent>  $event
     * @return bool
     */
    public function staysOnOneStack(string $event): bool
    {
        $isForNamed = $this->naming[$event] ??= $this->isForNamedActor($event);

        return $isForNamed && $this->anyEventStates->namesWaitingFor($event) === [];
    }

    /**
     * Whether every state with a method for the event acts only for the actor it names, worked out anew.
     *
     * @param  class-string<OneStackEvent>  $event
     * @return bool
     */
    private function isForNamedActor(string $event): bool
    {
        return $this->types->unboundListenersOf($event) === [] && array_all(
            $this->types->boundListenersOf($event),
            static fn (array $properties): bool => array_unique($properties) === self::ACTOR_PROPERTIES,
        );
    }
}
