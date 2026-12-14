<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Listeners\DeliverEventToStateStack;
use App\Engine\States\Listeners\RootStatePusher;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;

/**
 * Sends every bus event to the actors whose states handle it, and pushes the root states when an actor is created.
 */
final readonly class StateEventListener
{
    public function __construct(
        private StateTypeRegistry $types,
        private ActorResolver $actors,
    ) {}

    /**
     * Registers the listeners that send events to states and push root states.
     */
    public function registerOn(Dispatcher $events): void
    {
        $events->listen(BusMessage::class, RequestContainerListener::for(DeliverEventToStateStack::class));

        foreach ($this->createdActorClasses() as $actorClass) {
            $events->listen("eloquent.created: {$actorClass}", RequestContainerListener::for(RootStatePusher::class));
        }
    }

    /**
     * The actor classes some root is registered for, each once: a root declared for the actor contract belongs to
     * every class of actors, as no model event fires for an interface.
     *
     * @return list<class-string<Actor>|class-string<ActorType>>
     */
    private function createdActorClasses(): array
    {
        $declared = $this->types->actorTypes();
        $candidates = array_unique([...$this->actors->actorClasses(), ...$declared]);

        $created = array_filter($candidates, static fn (string $class): bool => self::isOfAnyType($class, $declared));

        return array_values($created);
    }

    /**
     * Whether a class of actors is one of the types, and a class whose records can be created.
     *
     * @param  class-string  $class
     * @param  list<class-string<Actor>|class-string<ActorType>>  $types
     * @return bool
     */
    private static function isOfAnyType(string $class, array $types): bool
    {
        if (! Reflector::isStrictSubtype($class, Model::class)) {
            return false;
        }

        return array_any($types, static fn (string $type): bool => Reflector::matchesType($class, $type));
    }
}
