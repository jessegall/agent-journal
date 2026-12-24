<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Models\ActorFrame;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Container\Container;

/**
 * The state objects of an actor's stack, built before its lock is taken, as building them is most of the work of a
 * walk. They hold no values yet: those are read under the lock, and a state that was not prepared is built there.
 */
#[Scoped]
final class PreparedStates
{
    /**
     * The states built and not used yet, by class.
     *
     * @var array<class-string<ActorState>, list<ActorState>>
     */
    private array $unused = [];

    /**
     * The roots of the actor prepared for, by its id. The type of an actor never changes, so they cannot grow old.
     *
     * @var array<string, list<class-string<ActorState>>>
     */
    private array $roots = [];

    public function __construct(
        private readonly Container $container,
        private readonly StateTypeRegistry $types,
    ) {}

    /**
     * Builds the states the actor's stack seems to hold now, in place of any prepared before.
     */
    public function prepareFor(Actor $actor): void
    {
        $this->clear();

        $this->roots[$actor->actorId()] = $this->types->rootsOf($actor);

        foreach (ActorFrame::query()->forActor($actor->actorId())->pluck('type') as $name) {
            if (! $this->types->knows($name)) {
                continue;
            }

            $class = $this->types->classOf($name);

            $this->unused[$class][] = $this->container->make($class);
        }
    }

    /**
     * The roots registered for the actor's type.
     *
     * @param  Actor  $actor
     * @return list<class-string<ActorState>>
     */
    public function rootsOf(Actor $actor): array
    {
        return $this->roots[$actor->actorId()] ?? $this->types->rootsOf($actor);
    }

    /**
     * A prepared state of the class without values, given out once; none when no more were prepared.
     *
     * @template TState of ActorState
     *
     * @param  class-string<TState>  $class
     * @return Option<TState>
     */
    public function take(string $class): Option
    {
        $states = $this->unused[$class] ?? [];
        $state = array_pop($states);

        if (! $state instanceof $class) {
            return new None();
        }

        $this->unused[$class] = $states;

        return new Some($state);
    }

    /**
     * Lets go of the states nobody used.
     */
    public function clear(): void
    {
        $this->unused = [];
        $this->roots = [];
    }
}
