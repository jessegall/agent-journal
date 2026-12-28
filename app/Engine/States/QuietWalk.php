<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\States\Dto\ReadStack;
use App\Engine\States\Models\ActorFrame;

/**
 * Finds a walk that changed nothing in the states of a stack but their counts, and saves those with one small update
 * each. Most tools do no more, so their stack is not saved whole and their card not written again.
 */
final readonly class QuietWalk
{
    public function __construct(private StateBuilder $builder, private StackMemory $memory) {}

    /**
     * Whether nothing was yielded and the states only counted; their counts are saved then.
     *
     * @param  Actor  $actor
     * @param  ReadStack  $read  the stack with its states as they are after the walk
     * @param  list<WalkResult>  $results
     * @return bool
     */
    public function hasSettled(Actor $actor, ReadStack $read, array $results): bool
    {
        $hasYields = array_any($results, static fn (WalkResult $result): bool => $result->hasYields());

        if ($hasYields || ! $this->isUnchanged($read)) {
            return false;
        }

        $this->saveCounts($read);

        $this->memory->forget($actor->actorId());

        return true;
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
