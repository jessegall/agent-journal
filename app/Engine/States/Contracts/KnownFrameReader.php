<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States;
use App\Engine\States\ActorState;
use App\Engine\States\Enums\HookType;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the frames of an actor's stack whose states a running domain registers, and builds their states.
 */
#[Scoped]
#[Bind(States\KnownFrameReader::class)]
interface KnownFrameReader
{
    /**
     * The states of one kind in batches of holders, in actor id order.
     *
     * @param  class-string<ActorState>  $state
     * @return iterable<array<string, list<ActorState>>>
     */
    public function batchesOf(string $state): iterable;

    /**
     * The states of the actor's stack, top first, as their frames hold them.
     *
     * @param  Actor  $actor
     * @return list<ActorState>
     */
    public function statesOf(Actor $actor): array;

    /**
     * The states on the actor's stack that are of one of these kinds, top first; none of the others is read.
     *
     * @param  Actor  $actor
     * @param  class-string  ...$classes  state classes, or contracts they fill in
     * @return list<ActorState>
     */
    public function statesLike(Actor $actor, string ...$classes): array;

    /**
     * Which of the actors have the state on their stack, by their ids.
     *
     * @param  class-string<ActorState>  $state
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function holdersOf(string $state, array $actorIds): array;

    /**
     * Every actor with the state on its stack, by its id.
     *
     * @param  class-string<ActorState>  $state
     * @return list<string>
     */
    public function allHoldersOf(string $state): array;

    /**
     * The states of the kinds on the stack of each of the actors, top first, by the id of the actor, read at once.
     *
     * @param  list<string>  $actorIds
     * @param  class-string  ...$classes
     * @return array<string, list<ActorState>>
     */
    public function statesLikeEach(array $actorIds, string ...$classes): array;

    /**
     * The state of the class on the stack of each of the actors that has one, by the id of its actor.
     *
     * @template TState of ActorState
     *
     * @param  class-string<TState>  $state
     * @param  list<string>  $actorIds
     * @return array<string, TState>
     */
    public function heldBy(string $state, array $actorIds): array;

    /**
     * The actors holding the state with any one of the given sets of values.
     *
     * @param  class-string<ActorState>  $state
     * @param  list<non-empty-array<string, mixed>>  $values
     * @return list<string>
     */
    public function holdersMatching(string $state, array $values): array;

    /**
     * Whether a state on the actor's stack can answer the hook.
     */
    public function canAnswer(string $actorId, HookType $hook): bool;
}
