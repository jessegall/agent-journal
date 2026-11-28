<?php

declare(strict_types=1);

namespace App\Stacks\Mutations;

use App\Models\Agents\AgentStackRow;
use App\Stacks\AgentStack;
use App\Stacks\AgentState;
use App\Stacks\Exceptions\FrameNotHeld;
use App\Stacks\StackRestorer;
use App\Stacks\StateCommandPublisher;
use App\Stacks\StateTypes;
use App\Values\StackTarget;

/**
 * The one way a state is pushed onto a stack, for every caller that has already authorized and locked it: finished
 * frames leave, the state goes on top unless the stack already holds it, and the stack is saved when its frames
 * changed.
 */
final readonly class StatePush
{
    public function __construct(
        private StackRestorer $restorer,
        private StateTypes $types,
        private StateCommandPublisher $stateCommands,
    ) {}

    /**
     * Pushes the state and answers the stack as it was saved, for a caller that checks what the push left.
     */
    public function push(StackTarget $target, AgentStackRow $row, AgentState $state): AgentStack
    {
        $before = $this->restorer->restore($row->frames, $row->target);
        $after = $this->prepare($target, $before, $state);
        $this->persist($row, $before, $after);

        return $after;
    }

    /**
     * Lifts the live frame of the state to the top with its own values and answers the stack as it was saved.
     *
     * @throws FrameNotHeld when the stack holds no live frame of the state
     */
    public function lift(StackTarget $target, AgentStackRow $row, AgentState $state): AgentStack
    {
        $before = $this->restorer->restore($row->frames, $row->target);

        if (! $before->holdsLive($state)) {
            throw FrameNotHeld::for($state, $target);
        }

        $after = $before->withLiveFrameLifted($state);
        $this->runMoments($target, $before, $after);
        $this->persist($row, $before, $after);

        return $after;
    }

    /**
     * The stack with the state on top and finished frames gone, its moments run once, here: what a state sets on
     * entering, resuming or leaving is kept with its frame.
     */
    public function prepare(StackTarget $target, AgentStack $before, AgentState $state): AgentStack
    {
        $after = $before->withoutExposedInactive()->withStateOnTop($state);
        $this->runMoments($target, $before, $after);

        return $after;
    }

    /**
     * Saves the stack when it differs from what the row held, by its frames or by their values.
     */
    public function persist(AgentStackRow $row, AgentStack $before, AgentStack $after): void
    {
        if ($after->records() == $before->records()) {
            return;
        }

        $row->saveFrames($after->records(), $this->types->ticking());
    }

    private function runMoments(StackTarget $target, AgentStack $before, AgentStack $after): void
    {
        if ($after->frameIds() !== $before->frameIds()) {
            $this->stateCommands->publishMoments($target, $before->snapshot(), $after);
        }
    }
}
