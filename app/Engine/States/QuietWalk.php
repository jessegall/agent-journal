<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Dto\KnownStack;
use App\Engine\States\Dto\ReadStack;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\Models\ToolCard;

/**
 * Gives hook calls to the states of an actor and saves its counts alone, for calls that change nothing else, as most
 * do.
 */
final readonly class QuietWalk
{
    public function __construct(
        private StateTypeRegistry $types,
        private StackMemory $memory,
        private StateBuilder $builder,
        private StackWalk $walk,
        private KnownFrameReader $knownFrames,
    ) {}

    /**
     * What the states answer to each call; none when a call changes something, and the whole stack has to be saved.
     *
     * @param  Actor  $actor
     * @param  list<HookCall>  $calls
     * @return Option<list<WalkResult>>
     */
    public function resultsOf(Actor $actor, array $calls): Option
    {
        $states = $this->statesOf($actor);
        $results = [];

        foreach ($calls as $call) {
            foreach ($states as $read) {
                $results[] = $this->walk->requestStates($read->states, HookType::from($call->event), $call);
            }
        }

        if (! $this->leftNothing($results, $states)) {
            return new None();
        }

        $states->map($this->saveCounts(...));

        $this->memory->forget($actor->actorId());

        return new Some($results);
    }

    /**
     * Whether the calls that gave the results yielded nothing and left the states as they were.
     *
     * @param  list<WalkResult>  $results
     * @param  Option<ReadStack>  $states
     * @return bool
     */
    private function leftNothing(array $results, Option $states = new None()): bool
    {
        return $states->filter($this->isUnchanged(...))->isDefined()
            && ! array_any($results, static fn (WalkResult $result): bool => $result->hasYields());
    }

    /**
     * Whether the event changes nothing in the states of the actor.
     */
    public function isQuietAt(Actor $actor, string $method, object $event): bool
    {
        $quiet = $this->statesOf($actor)->filter($this->staysQuietAt(?, $method, $event));

        $quiet->map($this->saveCounts(...));

        return $quiet->isDefined();
    }

    /**
     * Whether the states that were read yield nothing at the event and stay as they are.
     */
    private function staysQuietAt(ReadStack $read, string $method, object $event): bool
    {
        return ! $this->walk->requestStates($read->states, $method, $event)->hasYields() && $this->isUnchanged($read);
    }

    /**
     * The states of the actor's stack as they stand; none while a root is missing or its card has to be written again.
     *
     * @param  Actor  $actor
     * @return Option<ReadStack>
     */
    private function statesOf(Actor $actor): Option
    {
        $stack = $this->knownFrames->stackOf($actor);

        if ($this->missesRoot($actor, $stack) || ! ToolCard::query()->forActor($actor)->notStale()->exists()) {
            return new None();
        }

        return new Some(new ReadStack($stack, array_map($this->knownFrames->stateOf(...), $stack->frames)));
    }

    /**
     * Whether a root state of the actor does not stand on its stack yet.
     */
    private function missesRoot(Actor $actor, KnownStack $stack): bool
    {
        $held = array_map(static fn (ActorFrame $frame): string => $frame->type, $stack->frames);
        $roots = array_map(StateTypeRegistry::nameOfClass(...), $this->types->rootsOf($actor));

        return array_diff($roots, $held) !== [];
    }

    /**
     * Whether no state is finished and each holds what its frame saved, its counts aside.
     */
    private function isUnchanged(ReadStack $read): bool
    {
        return array_all($read->states, fn (ActorState $state, int $index): bool => ! $state->isFinished()
            && $this->holdsSaved($state, $read->stack->frames[$index]));
    }

    /**
     * Whether the values of the state are those its frame saved, as the database gives them back.
     */
    private function holdsSaved(ActorState $state, ActorFrame $frame): bool
    {
        $counts = array_flip($this->builder->countsOf($state));
        $values = json_encode($this->builder->valuesOf($state), JSON_THROW_ON_ERROR);
        $held = json_decode($values, true, flags: JSON_THROW_ON_ERROR);

        return array_diff_key($held, $counts) == array_diff_key($frame->data, $counts);
    }

    /**
     * Saves how much each count of the states went up, one small update for each.
     */
    private function saveCounts(ReadStack $read): void
    {
        foreach ($read->states as $index => $state) {
            $values = $this->builder->valuesOf($state);
            $frame = $read->stack->frames[$index];

            foreach ($this->builder->countsOf($state) as $name) {
                $before = Option::fromArraysValue($frame->data, $name)->getOrElse(0);

                $frame->countUp($name, $values[$name] - $before);
            }
        }
    }
}
