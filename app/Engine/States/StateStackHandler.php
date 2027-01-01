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
use App\Engine\Reflection\Reflector;
use App\Engine\States\Contracts\OneStackEvent;
use App\Engine\States\Dto\KnownStack;
use App\Engine\States\Dto\NewChild;
use App\Engine\States\Dto\NewFrame;
use App\Engine\States\Dto\ReadStack;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Exceptions\StateRefused;
use App\Engine\States\Exceptions\WalkNeedsOwnCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\Models\ToolCard;
use Generator;
use Illuminate\Support\Arr;
use Psr\Log\LoggerInterface;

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
        private OwnEventRule $ownEvents,
        private StackMemory $memory,
        private LoggerInterface $log,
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
     * Whether the actor has a run open, whose tools a card is for.
     */
    protected function hasOpenRun(Actor $actor): bool
    {
        return $this->cards->callerOf($actor)->isDefined();
    }

    /**
     * An empty queue for what the states of the actor yield in this command.
     *
     * @param  Actor  $actor
     * @param  list<class-string>  $walked  the kind of the event the command itself walks, when it walks one
     * @return OwnEventQueue
     */
    protected function queueFor(Actor $actor, array $walked = []): OwnEventQueue
    {
        return new OwnEventQueue($actor->actorId(), $this->ownEvents, $walked);
    }

    /**
     * Runs the steps with what they yield taken by the queue, and gives what they return.
     *
     * @template TReturn
     *
     * @param  OwnEventQueue  $queue
     * @param  Generator<int, BusMessage|AtomicCommandBatch, mixed, TReturn>  $steps
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, TReturn>
     */
    protected function queued(OwnEventQueue $queue, Generator $steps): Generator
    {
        while ($steps->valid()) {
            $answer = null;

            foreach ($queue->take($steps->current()) as $message) {
                $answer = yield $message;
            }

            $steps->send($answer);
        }

        return $steps->getReturn();
    }

    /**
     * Walks the stack for the events that wait in the queue and sends on what was yielded after them, then writes the
     * card of the stack once.
     *
     * @param  Actor  $actor
     * @param  OwnEventQueue  $queue
     * @param  WalkResult  $last  what the last walk of the command itself gave
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    protected function finishWalk(Actor $actor, OwnEventQueue $queue, WalkResult $last): Generator
    {
        yield from $this->walkQueued($actor, $queue);

        if ($queue->hasWalked) {
            $this->keepCard($actor);
        } else {
            $this->keepCardAfter($actor, $last);
        }
    }

    /**
     * Walks the stack for each event that waits and sends on the rest in its order. An event behind something sent, or
     * whose walk failed, goes out for a walk of its own; one raised again while its kind was walked never does.
     *
     * @param  Actor  $actor
     * @param  OwnEventQueue  $queue
     * @return Generator<int, BusMessage>
     */
    protected function walkQueued(Actor $actor, OwnEventQueue $queue): Generator
    {
        foreach ($queue->takeHeld() as $message) {
            if ($queue->canWalk($message)) {
                foreach ($this->walkOwnEvent($actor, $queue, $message) as $messages) {
                    yield $message->walked();

                    yield from $messages;

                    continue 2;
                }
            }

            $queue->noteSent($message);

            yield $message;
        }

        foreach ($queue->takeRepeated() as $event) {
            foreach ($this->walkOwnEvent($actor, $queue, $event) as $messages) {
                yield from $messages;
            }
        }
    }

    /**
     * Walks the stack for an event one of its own states raised, in the transaction of that walk, and gives what goes
     * out for it; none when it could not be walked there.
     *
     * @param  Actor  $actor
     * @param  OwnEventQueue  $queue
     * @param  OneStackEvent  $event
     * @return Option<list<BusMessage>>
     */
    private function walkOwnEvent(Actor $actor, OwnEventQueue $queue, OneStackEvent $event): Option
    {
        $during = $queue->during($event);

        $yielded = $this->memory->attempt(
            fn (): array => self::messagesIn($this->stepsOfOwnEvent($actor, $during, $event)),
        );

        if ($yielded->isDefined()) {
            $queue->noteWalked($during);
        }

        return $yielded;
    }

    /**
     * Gives the event to the states of the stack as it stands now, and then the events those raise about it.
     *
     * @param  Actor  $actor
     * @param  OwnEventQueue  $queue  the one for what this walk yields
     * @param  OneStackEvent  $event
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function stepsOfOwnEvent(Actor $actor, OwnEventQueue $queue, OneStackEvent $event): Generator
    {
        $stack = $this->knownFrames->stackOf($actor);
        $states = array_map($this->stateOf(...), $stack->frames);
        $result = $this->walk->requestStates($states, self::eventMethodOf($event), $event);

        $this->saveStates($stack, $states);

        yield from $this->queued($queue, $this->applyYields($actor, $stack, $result));

        yield from $this->walkQueued($actor, $queue);
    }

    /**
     * What the steps yield, in their order; refused for commands that run at once.
     *
     * @param  Generator<int, BusMessage|AtomicCommandBatch>  $steps
     * @return list<BusMessage>
     */
    private static function messagesIn(Generator $steps): array
    {
        $messages = [];

        foreach ($steps as $yielded) {
            if ($yielded instanceof AtomicCommandBatch) {
                throw new WalkNeedsOwnCommand();
            }

            $messages[] = $yielded;
        }

        return $messages;
    }

    /**
     * The name of the method with which a state takes the event.
     */
    protected static function eventMethodOf(BusMessage $event): string
    {
        return 'on'.Reflector::of($event)->shortName();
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
                $this->log->error('A state gave a line at the start of a session, which no agent reads.', [
                    'line' => $line,
                ]);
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
        $known = $stack;
        $states = array_map($this->stateOf(...), $known->frames);
        $results = [];
        $hasLeft = false;

        $this->walk->begin();

        foreach ($calls as $call) {
            $result = $this->walk->requestNext($states, $call);

            $results[] = $result;

            if (! $result->hasYields() && ! self::hasFinishedState($states)) {
                continue;
            }

            $this->saveStates($known, $states);

            yield from $this->applyYields($actor, $known, $result);

            // A state that ended without a word left the stack, so the rules on the card no longer hold.
            $hasLeft = true;

            $known = $this->knownFrames->stackOf($actor);
            $states = array_map($this->stateOf(...), $known->frames);

            $this->walk->begin();
        }

        $read = new ReadStack($known, $states);
        $hasSettled = $this->isUnchanged($actor, $read, $results, $hasLeft);

        if (! $hasSettled) {
            $this->saveStates($known, $states);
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
     * Whether the calls left the states as they were, so there is nothing to save.
     *
     * @param  Actor  $actor
     * @param  ReadStack  $read
     * @param  list<WalkResult>  $results
     * @param  bool  $hasLeft  whether a state left the stack meanwhile
     * @return bool
     */
    private function isUnchanged(Actor $actor, ReadStack $read, array $results, bool $hasLeft): bool
    {
        return ! $hasLeft && $this->quiet->hasSettled($actor, $read, $results);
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

        $children = [];

        foreach ($result->children as $position => $yielded) {
            array_push($children, ...array_map(NewChild::under(?, $stack->frames[$position]), $yielded));
        }

        yield from $this->pushAll($actor, $children);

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
        yield from $this->pushAll($actor, [new NewChild($state)]);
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

        $missing = Arr::reject(
            array_reverse($this->types->rootsOf($actor)),
            static fn (string $class): bool => in_array(StateTypeRegistry::nameOfClass($class), $held, true),
        );

        if ($missing === []) {
            return $stack;
        }

        $roots = array_map(
            fn (string $class): ActorState => $this->builder->build($class, [], $actor->actorId()),
            array_values($missing),
        );

        yield from $this->pushRoots($actor, $roots);

        return $this->knownFrames->stackOf($actor);
    }

    /**
     * Enters the roots and puts them under the stack in one go, each below the one before it, with the children they
     * yield on top.
     *
     * @param  Actor  $actor
     * @param  list<ActorState>  $roots
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function pushRoots(Actor $actor, array $roots): Generator
    {
        $entered = array_map($this->walk->enter(...), $roots);
        $position = $this->knownFrames->positionUnder($actor);
        $frames = ActorFrame::pushAllUnder($actor, $position, array_map($this->frameFor(?), $roots));
        $children = [];

        foreach ($entered as $place => $result) {
            yield from $result->messages;

            array_push($children, ...self::childrenIn($result, $frames[$place]));
        }

        yield from $this->pushAll($actor, $children);
    }

    /**
     * The state a frame holds, built from its saved values.
     */
    protected function stateOf(ActorFrame $frame): ActorState
    {
        return $this->knownFrames->stateOf($frame);
    }

    /**
     * Puts the states on top of the stack in their order, saved together as long as entering one yields nothing; one with
     * an active twin hands its values to that.
     *
     * @param  Actor  $actor
     * @param  list<NewChild>  $children
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    private function pushAll(Actor $actor, array $children): Generator
    {
        $waiting = [];

        foreach ($children as $child) {
            $type = $this->types->nameOf($child->state);

            // One that waits to be saved can be the twin of this one.
            if (array_any($waiting, static fn (NewFrame $frame): bool => $frame->type === $type)) {
                $this->saveOnTop($actor, $waiting);

                $waiting = [];
            }

            if ($this->combineWithTwin($this->knownFrames->stackOf($actor), $child->state, $child->parent)) {
                continue;
            }

            $child->state->actorId = $actor->actorId();

            $entered = $this->walk->enter($child->state);

            $waiting[] = $this->frameFor($child->state, $child->parent);

            if (! $entered->hasYields()) {
                continue;
            }

            $saved = $this->saveOnTop($actor, $waiting);
            $waiting = [];

            yield from $entered->messages;

            foreach ($saved as $frame) {
                yield from $this->pushAll($actor, self::childrenIn($entered, $frame));
            }
        }

        $this->saveOnTop($actor, $waiting);
    }

    /**
     * Saves the frames on top of the actor's stack, and gives the last of them, the topmost now; none without frames.
     *
     * @param  Actor  $actor
     * @param  list<NewFrame>  $frames
     * @return Option<ActorFrame>
     */
    private function saveOnTop(Actor $actor, array $frames): Option
    {
        if ($frames === []) {
            return new None();
        }

        $saved = ActorFrame::pushAllOn($actor, $this->knownFrames->stackOf($actor)->positionOnTop, $frames);

        return Option::fromValue(array_last($saved));
    }

    /**
     * What the frame of the state holds, with the frame that yielded it when there is one.
     *
     * @param  ActorState  $state
     * @param  Option<ActorFrame>  $parent
     * @return NewFrame
     */
    private function frameFor(ActorState $state, Option $parent = new None()): NewFrame
    {
        $this->types->assertListed($state);

        return new NewFrame($this->types->nameOf($state), $this->builder->valuesOf($state), $parent);
    }

    /**
     * The children the state of the frame yielded as it was entered.
     *
     * @param  WalkResult  $entered
     * @param  ActorFrame  $frame
     * @return list<NewChild>
     */
    private static function childrenIn(WalkResult $entered, ActorFrame $frame): array
    {
        return array_map(NewChild::under(?, $frame), array_merge([], ...$entered->children));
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

            $new = $this->frameFor($started->state, new Some($parent));

            foreach (ActorFrame::pushAllOn($actor, $stack->positionOnTop, [$new]) as $frame) {
                yield from $this->pushAll($actor, self::childrenIn($started->entered, $frame));
            }
        }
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
        foreach ($stack->finishedLeaves($this->finishedStateOf(...)) as $frame => $state) {
            $left = $this->walk->leave($state);

            $frame->delete();

            yield from $left->messages;
        }
    }

    /**
     * The state of the frame when it is finished; none for one that goes on.
     *
     * @param  ActorFrame  $frame
     * @return Option<ActorState>
     */
    private function finishedStateOf(ActorFrame $frame): Option
    {
        if (! $this->types->canFinish($frame->type)) {
            return new None();
        }

        $state = $this->stateOf($frame);

        if (! $state->isFinished()) {
            return new None();
        }

        return new Some($state);
    }
}
