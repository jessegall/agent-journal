<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Closure;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
        $frames = $this->knownFramesOf($actor);
        $states = array_map($this->stateOf(...), $frames);
        $result = $this->walk->requestStates($states, $handler, $input);
        $reached = array_slice($frames, 0, $result->reachedFrames, true);

        foreach ($reached as $index => $frame) {
            $frame->saveData($this->builder->valuesOf($states[$index]));
        }

        yield from $result->messages;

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
        yield from $this->pushFrom($actor, $state, None::create());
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
        $held = array_map(static fn (ActorFrame $frame): string => $frame->type, $this->knownFramesOf($actor));

        foreach (array_reverse($this->types->rootsOf($actor)) as $class) {
            $root = $this->builder->build($class, [], $actor->getKey());
            $name = $this->types->nameOf($root);

            if (in_array($name, $held, true)) {
                continue;
            }

            yield from $this->enterState($actor, $root, ActorFrame::pushUnder(...));
        }
    }

    /**
     * The state a frame holds, built from its saved values.
     */
    protected function stateOf(ActorFrame $frame): ActorState
    {
        $class = $this->types->classOf($frame->type);

        return $this->builder->build($class, $frame->data, $frame->actor_id);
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
     * Enters a state and puts it on top of the stack, with the frame that yielded it when there is one.
     *
     * @param  Actor  $actor
     * @param  ActorState  $state
     * @param  Option<string>  $parentId
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function pushFrom(Actor $actor, ActorState $state, Option $parentId): Generator
    {
        $state->actorId = $actor->getKey();

        yield from $this->enterState(
            $actor,
            $state,
            static fn (Actor $owner, string $type, array $data): ActorFrame => ActorFrame::pushOn($owner, $type, $data, $parentId),
        );
    }

    /**
     * Removes the finished states at the top of the stack, each with what it yields on leaving.
     *
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function removeFinishedStates(Actor $actor): Generator
    {
        foreach ($this->knownFramesOf($actor) as $frame) {
            $state = $this->stateOf($frame);

            if (! $state->isFinished()) {
                return;
            }

            $left = $this->walk->leave($state);

            $frame->delete();

            yield from $left->messages;
        }
    }

    /**
     * The frames of the actor's stack, top first. A frame whose state no running domain registers is passed over, with every frame
     * that came from it, and stays saved until its domain is back.
     *
     * @param  Actor  $actor
     * @return list<ActorFrame>
     */
    private function knownFramesOf(Actor $actor): array
    {
        $known = [];
        $passedOver = [];

        foreach (ActorFrame::query()->ofActor($actor->getKey())->topFirst()->get()->reverse() as $frame) {
            $isFromPassedOver = $frame->parent_id->filter(static fn (string $id): bool => in_array($id, $passedOver, true))->isDefined();
            $isPassedOver = $isFromPassedOver || ! $this->types->knows($frame->type);

            if ($isPassedOver) {
                $passedOver[] = $frame->id;
            } else {
                $known[] = $frame;
            }
        }

        return array_reverse($known);
    }
}
