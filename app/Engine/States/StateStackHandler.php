<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Exceptions\StateRefused;
use App\Engine\States\Models\ActorFrame;
use Closure;
use Generator;

/**
 * What every command on an actor's stack shares: walking the stack and saving what the walk changed, pushing the child
 * states it yielded, removing finished states from the top, and yielding the commands the states yielded.
 */
abstract readonly class StateStackHandler extends CommandHandler
{
    public function __construct(
        protected StateTypeRegistry $types,
        protected StateBuilder $builder,
        protected StackWalk $walk,
        protected KnownFrameReader $knownFrames,
        private StackLock $lock,
    ) {}

    /**
     * Walks the actor's stack with the input and gives back what its states yield.
     *
     * @param  Actor  $actor
     * @param  string|HookType  $handler
     * @param  object  $input
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, WalkResult>
     */
    protected function walkStack(Actor $actor, string|HookType $handler, object $input): Generator
    {
        $this->lock->acquire($actor);

        $frames = $this->knownFrames->framesOf($actor);
        $states = array_map($this->stateOf(...), $frames);
        $result = $this->walk->requestStates($states, $handler, $input);
        $reached = array_slice($frames, 0, $result->reachedFrames, true);

        foreach ($reached as $index => $frame) {
            $frame->saveData($this->builder->valuesOf($states[$index]));
        }

        yield from $result->messages;

        foreach ($result->startedChildren as $position => $startedChildren) {
            yield from $this->saveStartedChildren($actor, $startedChildren, $frames[$position]);
        }

        foreach ($result->children as $position => $children) {
            yield from $this->pushChildren($actor, $children, $frames[$position]);
        }

        yield from $this->removeFinishedStates($actor);

        return $result;
    }

    /**
     * Enters a state and puts it on top of the stack, with the children it yields above it.
     *
     * @param  Actor  $actor
     * @param  ActorState  $state
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    protected function push(Actor $actor, ActorState $state): Generator
    {
        $this->lock->acquire($actor);

        yield from $this->pushFrom($actor, $state);
    }

    /**
     * Puts each root of the actor's type it does not hold yet under its stack, entering it, with the children it yields
     * on top.
     *
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    protected function pushMissingRootStates(Actor $actor): Generator
    {
        $this->lock->acquire($actor);

        $held = array_map(static fn (ActorFrame $frame): string => $frame->type, $this->knownFrames->framesOf($actor));

        foreach (array_reverse($this->types->rootsOf($actor)) as $class) {
            if (in_array(StateTypeRegistry::nameOfClass($class), $held, true)) {
                continue;
            }

            $root = $this->builder->build($class, [], $actor->getKey());

            yield from $this->enterState($actor, $root, $this->pushedUnder(...));
        }
    }

    /**
     * The state a frame holds, built from its saved values.
     */
    protected function stateOf(ActorFrame $frame): ActorState
    {
        return $this->knownFrames->stateOf($frame);
    }

    /**
     * Enters a state, saves it on the stack at the position the given method inserts it, and pushes the children it yields.
     *
     * @param  Actor  $actor
     * @param  ActorState  $state
     * @param  Closure(Actor, string, array<string, mixed>): ActorFrame  $insert
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function enterState(Actor $actor, ActorState $state, Closure $insert): Generator
    {
        $entered = $this->walk->enter($state);
        $name = $this->types->nameOf($state);
        $values = $this->builder->valuesOf($state);

        $frame = $insert($actor, $name, $values);

        yield from $entered->messages;

        foreach ($entered->children as $children) {
            yield from $this->pushChildren($actor, $children, $frame);
        }
    }

    /**
     * Puts the states a frame yielded on top of the stack, one after the other.
     *
     * @param  Actor  $actor
     * @param  list<ActorState>  $children
     * @param  ActorFrame  $parent
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function pushChildren(Actor $actor, array $children, ActorFrame $parent): Generator
    {
        foreach ($children as $child) {
            yield from $this->pushFrom($actor, $child, new Some($parent->id));
        }
    }

    /**
     * Saves the children a frame started with the hook call above it, each already entered and given the call; a keyed
     * child whose twin is active hands its values to the twin instead.
     *
     * @param  Actor  $actor
     * @param  list<StartedChild>  $startedChildren
     * @param  ActorFrame  $parent
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function saveStartedChildren(Actor $actor, array $startedChildren, ActorFrame $parent): Generator
    {
        $parentId = new Some($parent->id);

        foreach ($startedChildren as $started) {
            if ($this->combineWithTwin($actor, $started->state, $parentId)) {
                continue;
            }

            $started->state->actorId = $actor->getKey();

            $name = $this->types->nameOf($started->state);
            $values = $this->builder->valuesOf($started->state);
            $frame = $this->pushedOn($actor, $name, $values, $parentId);

            foreach ($started->entered->children as $children) {
                yield from $this->pushChildren($actor, $children, $frame);
            }
        }
    }

    /**
     * Enters a state and puts it on top of the stack, with the frame that yielded it when there is one.
     *
     * @param  Actor  $actor
     * @param  ActorState  $state
     * @param  Option<string>  $parentId
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function pushFrom(Actor $actor, ActorState $state, Option $parentId = new None()): Generator
    {
        if ($this->combineWithTwin($actor, $state, $parentId)) {
            return;
        }

        $state->actorId = $actor->getKey();

        yield from $this->enterState(
            $actor,
            $state,
            fn (
                Actor $owner,
                string $type,
                array $data,
            ): ActorFrame => $this->pushedOn($owner, $type, $data, $parentId),
        );
    }

    /**
     * Saves a frame below every frame of the actor's stack.
     *
     * @param  Actor  $actor
     * @param  string  $type
     * @param  array<string, mixed>  $data
     * @return ActorFrame
     */
    private function pushedUnder(Actor $actor, string $type, array $data): ActorFrame
    {
        return ActorFrame::pushUnder($actor, $this->knownFrames->positionUnder($actor), $type, $data);
    }

    /**
     * Saves a frame on top of the actor's stack, with the frame that yielded it when there is one.
     *
     * @param  Actor  $actor
     * @param  string  $type
     * @param  array<string, mixed>  $data
     * @param  Option<string>  $parentId
     * @return ActorFrame
     */
    private function pushedOn(Actor $actor, string $type, array $data, Option $parentId = new None()): ActorFrame
    {
        return ActorFrame::pushOn($actor, $this->knownFrames->positionOnTop($actor), $type, $data, $parentId);
    }

    /**
     * Hands a keyed child's values to the active child of the same class and key under the same parent, when there is
     * one, and saves it; whether it did.
     *
     * @param  Actor  $actor
     * @param  ActorState  $state
     * @param  Option<string>  $parentId
     * @return bool
     */
    private function combineWithTwin(Actor $actor, ActorState $state, Option $parentId = new None()): bool
    {
        $key = $this->keyOf($state);

        if ($key === null) {
            return false;
        }

        foreach ($this->knownFrames->framesOf($actor) as $frame) {
            $twin = $this->stateOf($frame);

            if ($this->isActiveTwin($frame, $twin, $key, $parentId)) {
                $twin->combine($state);

                $frame->saveData($this->builder->valuesOf($twin));

                return true;
            }
        }

        return false;
    }

    /**
     * Whether the frame's state is an unfinished child of the same key under the same parent.
     *
     * @param  ActorFrame  $frame
     * @param  ActorState  $twin
     * @param  list<string>  $key
     * @param  Option<string>  $parentId
     * @return bool
     */
    private function isActiveTwin(ActorFrame $frame, ActorState $twin, array $key, Option $parentId): bool
    {
        return $this->isSameParent($frame, $parentId) && $this->keyOf($twin) === $key && ! $twin->isFinished();
    }

    /**
     * Whether the frame stands under the given parent, or under none when none is given.
     *
     * @param  ActorFrame  $frame
     * @param  Option<string>  $parentId
     * @return bool
     */
    private function isSameParent(ActorFrame $frame, Option $parentId): bool
    {
        return $frame->parent_id->getOrElse('') === $parentId->getOrElse('');
    }

    /**
     * The class and key values that make a keyed child one of its kind under its parent; null for a state without key
     * fields.
     *
     * @param  ActorState  $state
     * @return list<string>|null
     */
    private function keyOf(ActorState $state): array|null
    {
        $fields = $this->types->declarationOf($state::class)->uniqueBy;

        if ($fields === null) {
            return null;
        }

        $values = array_map(static fn (string $field): string => self::keyValueOf($state, $field), $fields);

        return [
            $state::class,
            ...$values,
        ];
    }

    /**
     * The value of one key field of the state; a blank one is refused.
     */
    private static function keyValueOf(ActorState $state, string $field): string
    {
        $value = $state->{$field};

        if (trim($value) === '') {
            throw StateRefused::blankKey($state::class, $field);
        }

        return $value;
    }

    /**
     * Removes every finished state no other frame came from, leaves before their parents, each with what it yields on
     * leaving; a finished state with work still open above it stays, silent.
     *
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function removeFinishedStates(Actor $actor): Generator
    {
        $childCounts = $this->knownFrames->childCountsOf($actor);

        foreach ($this->knownFrames->framesOf($actor) as $frame) {
            $state = $this->stateOf($frame);
            $isLeaf = $childCounts[$frame->id] === 0;

            if (! $isLeaf || ! $state->isFinished()) {
                continue;
            }

            $left = $this->walk->leave($state);

            $frame->delete();

            foreach ($frame->parent_id as $parentId) {
                $childCounts[$parentId]--;
            }

            yield from $left->messages;
        }
    }
}
