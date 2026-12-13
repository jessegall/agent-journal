<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Enums\HookType;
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
    ) {}

    /**
     * Walks the actor's stack with the input and gives back what its states yield.
     *
     * @return Generator<int, BusMessage, mixed, WalkResult>
     */
    protected function walkStack(Actor $actor, string|HookType $handler, object $input): Generator
    {
        $frames = self::framesOf($actor);
        $states = array_map($this->stateOf(...), $frames);
        $result = $this->walk->requestStates($states, $handler, $input);
        $reached = array_slice($frames, 0, $result->reachedFrames, true);

        foreach ($reached as $index => $frame) {
            $frame->saveData($this->builder->valuesOf($states[$index]));
        }

        yield from $result->messages;

        foreach ($result->children as $child) {
            yield from $this->push($actor, $child);
        }

        yield from $this->removeFinishedStates($actor);

        return $result;
    }

    /**
     * Enters a state and puts it on top of the stack, with the children it yields above it.
     *
     * @return Generator<int, BusMessage>
     */
    protected function push(Actor $actor, ActorState $state): Generator
    {
        $state->actorId = $actor->getKey();

        yield from $this->enterState($actor, $state, ActorFrame::pushOn(...));
    }

    /**
     * Puts each root of the actor's type it does not hold yet under its stack, entering it, with the children it yields
     * on top.
     *
     * @return Generator<int, BusMessage>
     */
    protected function pushMissingRootStates(Actor $actor): Generator
    {
        $held = array_map(static fn (ActorFrame $frame): string => $frame->type, self::framesOf($actor));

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
     * @param  Closure(Actor, string, array<string, mixed>): ActorFrame  $insert
     * @return Generator<int, BusMessage>
     */
    private function enterState(Actor $actor, ActorState $state, Closure $insert): Generator
    {
        $entered = $this->walk->enter($state);
        $name = $this->types->nameOf($state);
        $values = $this->builder->valuesOf($state);

        $insert($actor, $name, $values);

        yield from $entered->messages;

        foreach ($entered->children as $child) {
            yield from $this->push($actor, $child);
        }
    }

    /**
     * Removes the finished states at the top of the stack, each with what it yields on leaving.
     *
     * @return Generator<int, BusMessage>
     */
    private function removeFinishedStates(Actor $actor): Generator
    {
        foreach (self::framesOf($actor) as $frame) {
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
     * The frames of the actor's stack, top first.
     *
     * @return list<ActorFrame>
     */
    private static function framesOf(Actor $actor): array
    {
        return ActorFrame::query()->ofActor($actor->getKey())->topFirst()->get()->values()->all();
    }
}
