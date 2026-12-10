<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Concerns;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\MomentReplyDriver;
use App\Deprecated\States\StackRestorer;
use App\Deprecated\States\StateTypeCatalogue;
use App\Deprecated\Support\Storage\FrameRecordList;

/**
 * Pushes a state onto a stack and saves it: finished frames go, the stack is saved, its moments run once, and what a
 * state set on entering, resuming or leaving is saved again. The class using it takes a StackRestorer named restorer,
 * a StateTypeCatalogue named types and a MomentReplyDriver named moments.
 *
 * @deprecated
 */
trait PushesStates
{
    /**
     * Pushes the state and answers the stack as it was saved, for a caller that checks what the push left.
     */
    private function pushState(StackTarget $target, AgentStackRecord $record, AgentState $state): AgentStack
    {
        $before = $this->restorer->restore($record->frames, $record->target);
        $after = $this->prepareStatePush($before, $state);
        $this->settleStatePush($target, $record, $before, $after);

        return $after;
    }

    /**
     * The stack with the state on top and finished frames gone; its moments run when it is settled.
     */
    private function prepareStatePush(AgentStack $before, AgentState $state): AgentStack
    {
        return $before->withoutExposedInactive()->withStateOnTop($state);
    }

    /**
     * Saves the stack, then runs its moments once, so a moment's command finds its frame saved, then saves again what a
     * state set on entering, resuming or leaving.
     */
    private function settleStatePush(
        StackTarget $target,
        AgentStackRecord $record,
        AgentStack $before,
        AgentStack $after,
    ): void {
        $this->persistStack($record, $before, $after);
        $saved = $after->records();
        $this->runStackMoments($target, $before, $after);

        if ($this->changedSavedRecords($after, $saved)) {
            $record->saveFrames($after->records(), $this->types->ticking());
        }
    }

    /**
     * Saves the stack when it differs from what the row held, by its frames or by their values.
     */
    private function persistStack(AgentStackRecord $record, AgentStack $before, AgentStack $after): void
    {
        if ($this->hasSameStackRecords($after, $before)) {
            return;
        }

        $record->saveFrames($after->records(), $this->types->ticking());
    }

    private function runStackMoments(StackTarget $target, AgentStack $before, AgentStack $after): void
    {
        if ($this->hasDifferentStackFrames($after, $before)) {
            $this->moments->drive($target, $before->snapshot(), $after);
        }
    }

    private function changedSavedRecords(
        AgentStack $after,
        FrameRecordList $saved,
    ): bool {
        return $after->records() != $saved;
    }

    private function hasSameStackRecords(AgentStack $after, AgentStack $before): bool
    {
        return $after->records() == $before->records();
    }

    private function hasDifferentStackFrames(AgentStack $after, AgentStack $before): bool
    {
        return $after->frameIds() !== $before->frameIds();
    }
}
