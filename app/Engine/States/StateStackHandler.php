<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Dto\FramePosition;
use App\Engine\States\Dto\KnownStack;
use App\Engine\States\Dto\ReadStack;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Exceptions\StateRefused;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\Models\ToolCard;
use Closure;
use Generator;
use Illuminate\Support\Facades\Log;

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
        private ToolCardReader $cards,
        protected QuietWalk $quiet,
    ) {}

    /**
     * Writes down the rules of the stack, as it stands after this command, for the next tool of the actor. A card written
     * from the same states stays, and without an open run it goes.
     *
     * @param  Actor  $actor
     * @param  bool  $isQuiet  whether the last walk changed nothing
     * @param  Option<list<ActorState>>  $states  those of the stack, top first; read when left out
     */
    protected function keepCard(Actor $actor, bool $isQuiet = false, Option $states = new None()): void
    {
        $written = ToolCard::query()->forActor($actor)->option();
        $caller = $this->cards->callerOf($actor);

        if ($caller->isEmpty()) {
            $written->map(static fn (ToolCard $left): mixed => $left->delete());

            return;
        }

        $toolCaller = $caller->get();

        if ($isQuiet && $written->filter(static fn (ToolCard $card): bool => $toolCaller->runId
            ->filter($card->holdsFor(...))->isDefined())->isDefined()) {
            return;
        }

        $digest = $this->cards->digestFor($actor, $toolCaller);

        if ($written->filter(static fn (ToolCard $kept): bool => $kept->isWrittenFrom($digest))->isDefined()) {
            return;
        }

        $card = $this->cards->cardFor($actor, $toolCaller, $states);

        foreach ($written as $kept) {
            $kept->rewrite($card, new Some($digest));

            return;
        }

        ToolCard::create($actor, $card, new Some($digest));
    }

    /**
     * Writes down the rules of the stack after a walk, unless the walk changed nothing and the card still holds for the
     * run of the actor.
     *
     * @param  Actor  $actor
     * @param  WalkResult  $last  what the last walk gave
     */
    protected function keepCardAfter(Actor $actor, WalkResult $last): void
    {
        $this->keepCard($actor, $last->isQuiet(), $last->statesLeft());
    }

    /**
     * Walks the actor's stack with the input and gives back what its states yield, with the context line a batch of
     * commands answers.
     *
     * @param  Actor  $actor
     * @param  string|HookType  $handler
     * @param  object  $input
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, WalkResult>
     */
    protected function walkStack(Actor $actor, string|HookType $handler, object $input): Generator
    {
        return yield from $this->walkKnownStack($actor, $this->knownFrames->stackOf($actor), $handler, $input);
    }

    /**
     * Walks the actor's stack as it was just read, as walkStack does; it is read again only when a state yielded
     * something that can change it.
     *
     * @param  Actor  $actor
     * @param  KnownStack  $stack  as it was read
     * @param  string|HookType  $handler
     * @param  object  $input
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, WalkResult>
     */
    protected function walkKnownStack(
        Actor $actor,
        KnownStack $stack,
        string|HookType $handler,
        object $input,
    ): Generator {
        $states = array_map($this->stateOf(...), $stack->frames);
        $result = $this->walk->requestStates($states, $handler, $input);

        if ($this->quiet->hasSettled($actor, new ReadStack($stack, $states), [$result])) {
            $result->noteQuiet();
        } else {
            $this->saveStates($stack, $states);

            yield from $this->applyYields($actor, $stack, $result);
        }

        if (! $result->hasYields() && ! self::hasFinishedState($states)) {
            $result->keepStates($states);
        }

        if ($handler instanceof HookType && $handler->isOneOf(HookType::SessionStarted, HookType::SessionResumed)) {
            foreach ($result->keepStartLine() as $line) {
                Log::error('A state gave a line at the start of a session, which no agent reads.', ['line' => $line]);
            }
        }

        return $result;
    }

    /**
     * Gives the hook calls one after the other to the states of the stack, which are built and saved once for all of them;
     * the stack is read again only after a call that can have changed it.
     *
     * @param  Actor  $actor
     * @param  KnownStack  $stack  as it was read
     * @param  list<HookCall>  $calls
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, list<WalkResult>>
     */
    protected function walkCalls(Actor $actor, KnownStack $stack, array $calls): Generator
    {
        $states = array_map($this->stateOf(...), $stack->frames);
        $results = [];
        $hasLeft = false;

        $this->walk->begin();

        foreach ($calls as $call) {
            $result = $this->walk->requestNext($states, $call);

            $results[] = $result;

            if (! $result->hasYields() && ! self::hasFinishedState($states)) {
                continue;
            }

            $this->saveStates($stack, $states);

            yield from $this->applyYields($actor, $stack, $result);

            // A state that ended without a word left the stack, so the rules on the card no longer hold.
            $hasLeft = true;

            $stack = $this->knownFrames->stackOf($actor);
            $states = array_map($this->stateOf(...), $stack->frames);

            $this->walk->begin();
        }

        $hasSettled = ! $hasLeft && $this->quiet->hasSettled($actor, new ReadStack($stack, $states), $results);

        if (! $hasSettled) {
            $this->saveStates($stack, $states);
        }

        foreach (array_slice($results, -1) as $last) {
            $last->keepStates($states);

            if ($hasSettled) {
                $last->noteQuiet();
            }
        }

        return $results;
    }

    /**
     * Whether one of the states is finished, so it can leave the stack.
     *
     * @param  list<ActorState>  $states
     * @return bool
     */
    private static function hasFinishedState(array $states): bool
    {
        return array_any($states, static fn (ActorState $state): bool => $state->isFinished());
    }

    /**
     * Saves the values of the states of a stack, from the top down.
     *
     * @param  KnownStack  $stack
     * @param  list<ActorState>  $states
     */
    private function saveStates(KnownStack $stack, array $states): void
    {
        foreach ($stack->frames as $index => $frame) {
            $frame->saveData($this->builder->valuesOf($states[$index]));
        }
    }

    /**
     * Sends the messages a walk yielded, puts the states it yielded on the stack, and lets go of the finished ones.
     *
     * @param  Actor  $actor
     * @param  KnownStack  $stack
     * @param  WalkResult  $result
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function applyYields(Actor $actor, KnownStack $stack, WalkResult $result): Generator
    {
        if ($result->hasYields()) {
            $this->walk->close();
        }

        foreach ($result->messages as $message) {
            $returned = yield $message;

            if ($returned instanceof ContextLine) {
                $result->addContext($returned->text);
            }
        }

        foreach ($result->startedChildren as $position => $startedChildren) {
            yield from $this->saveStartedChildren($actor, $startedChildren, $stack->frames[$position]);
        }

        foreach ($result->children as $position => $children) {
            yield from $this->pushChildren($actor, $children, $stack->frames[$position]);
        }

        yield from $this->removeFinishedStates($this->stackAfter($result, $actor, $stack));
    }

    /**
     * The actor's stack after the walk: read again when a state yielded something, as that may have changed it.
     */
    private function stackAfter(WalkResult $result, Actor $actor, KnownStack $walked): KnownStack
    {
        if ($result->hasYields()) {
            return $this->knownFrames->stackOf($actor);
        }

        return $walked;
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
        yield from $this->pushFrom($actor, $state);
    }

    /**
     * Restores missing roots and removes the marker from an actor whose stack was cleared.
     *
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    protected function restoreRoots(Actor $actor): Generator
    {
        $cleared = ActorFrame::query()->forActor($actor->actorId())->forTypes([ActorFrame::CLEARED])->delete();
        $held = $this->knownFrames->stackOf($actor);

        $stack = yield from $this->pushMissingRootStates($actor, new Some($held));

        if ($cleared > 0 || count($stack->frames) > count($held->frames)) {
            $this->keepCard($actor);
        }
    }

    /**
     * Puts each root of the actor's type it does not hold yet under its stack, entering it, with the children it yields
     * on top; returns the actor's stack as it then stands, read once when nothing was added.
     *
     * @param  Actor  $actor
     * @param  Option<KnownStack>  $known  the stack when it was already read
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, KnownStack>
     */
    protected function pushMissingRootStates(Actor $actor, Option $known = new None()): Generator
    {
        $stack = $known->getOrCall(fn (): KnownStack => $this->knownFrames->stackOf($actor));
        $held = array_map(static fn (ActorFrame $frame): string => $frame->type, $stack->frames);
        $pushedAny = false;

        foreach (array_reverse($this->types->rootsOf($actor)) as $class) {
            if (in_array(StateTypeRegistry::nameOfClass($class), $held, true)) {
                continue;
            }

            $root = $this->builder->build($class, [], $actor->actorId());
            $pushedAny = true;

            yield from $this->enterState($actor, $root, $this->pushedUnder(...));
        }

        if ($pushedAny) {
            return $this->knownFrames->stackOf($actor);
        }

        return $stack;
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
            yield from $this->pushFrom($actor, $child, new Some($parent));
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
        foreach ($startedChildren as $started) {
            $stack = $this->knownFrames->stackOf($actor);

            if ($this->combineWithTwin($stack, $started->state, new Some($parent))) {
                continue;
            }

            $started->state->actorId = $actor->actorId();

            $name = $this->types->nameOf($started->state);
            $values = $this->builder->valuesOf($started->state);
            $frame = $this->pushedOn($actor, $stack->positionOnTop, $name, $values, new Some($parent));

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
     * @param  Option<ActorFrame>  $parent
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function pushFrom(Actor $actor, ActorState $state, Option $parent = new None()): Generator
    {
        $stack = $this->knownFrames->stackOf($actor);

        if ($this->combineWithTwin($stack, $state, $parent)) {
            return;
        }

        $state->actorId = $actor->actorId();

        yield from $this->enterState(
            $actor,
            $state,
            $this->pushedOn(?, $stack->positionOnTop, ?, ?, $parent),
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
     * @param  FramePosition  $position  the depth above the top frame
     * @param  string  $type
     * @param  array<string, mixed>  $data
     * @param  Option<ActorFrame>  $parent
     * @return ActorFrame
     */
    private function pushedOn(
        Actor $actor,
        FramePosition $position,
        string $type,
        array $data,
        Option $parent = new None(),
    ): ActorFrame {
        return ActorFrame::pushOn($actor, $position, $type, $data, $parent);
    }

    /**
     * Hands a keyed child's values to the active child of the same class and key under the same parent, when there is
     * one, and saves it; whether it did.
     *
     * @param  KnownStack  $stack
     * @param  ActorState  $state
     * @param  Option<ActorFrame>  $parent
     * @return bool
     */
    private function combineWithTwin(KnownStack $stack, ActorState $state, Option $parent = new None()): bool
    {
        $key = $this->keyOf($state);

        if ($key->isEmpty()) {
            return false;
        }

        $type = $this->types->nameOf($state);

        // Building a state asks the container for all it needs, so only a frame that can be its twin is built.
        foreach ($stack->framesOfType($type) as $frame) {
            $twin = $this->stateOf($frame);

            if ($this->isActiveTwin($frame, $twin, $key->get(), $parent)) {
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
     * @param  Option<ActorFrame>  $parent
     * @return bool
     */
    private function isActiveTwin(ActorFrame $frame, ActorState $twin, array $key, Option $parent = new None()): bool
    {
        $hasSameKey = $this->keyOf($twin)->isSameAs(new Some($key));

        return $hasSameKey && $this->isSameParent($frame, $parent) && ! $twin->isFinished();
    }

    /**
     * Whether the frame stands under the given parent, or under none when none is given.
     *
     * @param  ActorFrame  $frame
     * @param  Option<ActorFrame>  $parent
     * @return bool
     */
    private function isSameParent(ActorFrame $frame, Option $parent = new None()): bool
    {
        return $frame->parent_id->isSameAs($parent->map(static fn (ActorFrame $above): string => $above->id));
    }

    /**
     * The class and key values that make a keyed child one of its kind under its parent; none for a state without key
     * fields.
     *
     * @param  ActorState  $state
     * @return Option<list<string>>
     */
    private function keyOf(ActorState $state): Option
    {
        return $this->types->keyFieldsOf($state::class)->map(static fn (array $fields): array => [
            $state::class,
            ...array_map(self::keyValueOf($state, ?), $fields),
        ]);
    }

    /**
     * The value of one key field of the state; a blank one is refused.
     */
    private static function keyValueOf(ActorState $state, string $field): string
    {
        $value = $state->{$field};

        if (Option::fromValue(trim($value))->isEmpty()) {
            throw StateRefused::blankKey($state::class, $field);
        }

        return $value;
    }

    /**
     * Removes every finished state no other frame came from, leaves before their parents, each with what it yields on
     * leaving; a finished state with work still open above it stays, silent.
     *
     * @param  KnownStack  $stack
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function removeFinishedStates(KnownStack $stack): Generator
    {
        $childCounts = $stack->childCounts;

        foreach ($stack->frames as $frame) {
            $isLeaf = $childCounts[$frame->id] === 0;

            if (! $isLeaf || ! $this->types->canFinish($frame->type)) {
                continue;
            }

            $state = $this->stateOf($frame);

            if (! $state->isFinished()) {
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
