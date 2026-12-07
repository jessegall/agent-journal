<?php

declare(strict_types=1);

namespace App\States\Mutations;

use App\Agents\Models\AgentStackRecord;
use App\States\AgentStack;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\MomentReplyDriver;
use App\States\StackRestorer;
use App\States\StateTypeCatalogue;

/**
 * The one way a state is pushed onto a stack, for every caller that has already authorized and locked it: finished
 * frames leave, the state goes on top unless the stack already holds it, and the stack is saved when its frames
 * changed.
 */
final readonly class StatePush
{
    public function __construct(
        private StackRestorer $restorer,
        private StateTypeCatalogue $types,
        private MomentReplyDriver $moments,
    ) {}

    /**
     * Pushes the state and answers the stack as it was saved, for a caller that checks what the push left.
     */
    public function push(StackTarget $target, AgentStackRecord $record, AgentState $state): AgentStack
    {
        $before = $this->restorer->restore($record->frames, $record->target);
        $after = $this->prepare($before, $state);
        $this->settle($target, $record, $before, $after);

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
    public function settle(StackTarget $target, AgentStackRecord $record, AgentStack $before, AgentStack $after): void
    {
        $this->persist($record, $before, $after);
        $saved = $after->records();
        $this->runMoments($target, $before, $after);

        if ($this->changedSavedRecords($after, $saved)) {
            $record->saveFrames($after->records(), $this->types->ticking());
        }
    }

    /**
     * Saves the stack when it differs from what the row held, by its frames or by their values.
     */
    public function persist(AgentStackRecord $record, AgentStack $before, AgentStack $after): void
    {
        if ($this->hasSameRecords($after, $before)) {
            return;
        }

        $record->saveFrames($after->records(), $this->types->ticking());
    }

    private function runMoments(StackTarget $target, AgentStack $before, AgentStack $after): void
    {
        if ($this->hasDifferentFrames($after, $before)) {
            $this->moments->drive($target, $before->snapshot(), $after);
        }
    }

    private function changedSavedRecords(
        \App\States\AgentStack $after,
        \App\Support\Storage\FrameRecordList $saved,
    ): bool
    {
        return $after->records() != $saved;
    }

    private function hasSameRecords(\App\States\AgentStack $after, \App\States\AgentStack $before): bool
    {
        return $after->records() == $before->records();
    }

    private function hasDifferentFrames(\App\States\AgentStack $after, \App\States\AgentStack $before): bool
    {
        return $after->frameIds() !== $before->frameIds();
    }
}
