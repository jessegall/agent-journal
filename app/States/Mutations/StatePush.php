<?php

declare(strict_types=1);

namespace App\States\Mutations;

use App\Agents\Models\AgentStackRow;
use App\States\AgentStack;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\Exceptions\FrameNotHeld;
use App\States\MomentAnswers;
use App\States\StackRestorer;
use App\States\StateTypes;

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
        private MomentAnswers $moments,
    ) {}

    /**
     * Pushes the state and answers the stack as it was saved, for a caller that checks what the push left.
     */
    public function push(StackTarget $target, AgentStackRow $row, AgentState $state): AgentStack
    {
        $before = $this->restorer->restore($row->frames, $row->target);
        $after = $this->prepare($before, $state);
        $this->settle($target, $row, $before, $after);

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
        $this->settle($target, $row, $before, $after);

        return $after;
    }

    /**
     * Takes the live frame of the state off the stack as done and answers the stack as it was saved.
     *
     * @throws FrameNotHeld when the stack holds no live frame of the state
     */
    public function release(StackTarget $target, AgentStackRow $row, AgentState $state): AgentStack
    {
        $before = $this->restorer->restore($row->frames, $row->target);

        if (! $before->holdsLive($state)) {
            throw FrameNotHeld::for($state, $target);
        }

        $after = $before->withLiveFrameReleased($state);
        $this->settle($target, $row, $before, $after);

        return $after;
    }

    /**
     * The stack with the state on top and finished frames gone; its moments run when it is settled.
     */
    public function prepare(AgentStack $before, AgentState $state): AgentStack
    {
        return $before->withoutExposedInactive()->withStateOnTop($state);
    }

    /**
     * Saves the stack, then runs its moments once, so a moment's command finds its frame saved, then saves again what a
     * state set on entering, resuming or leaving.
     */
    public function settle(StackTarget $target, AgentStackRow $row, AgentStack $before, AgentStack $after): void
    {
        $this->persist($row, $before, $after);
        $saved = $after->records();
        $this->runMoments($target, $before, $after);

        if ($after->records() != $saved) {
            $row->saveFrames($after->records(), $this->types->ticking());
        }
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
            $this->moments->drive($target, $before->snapshot(), $after);
        }
    }
}
