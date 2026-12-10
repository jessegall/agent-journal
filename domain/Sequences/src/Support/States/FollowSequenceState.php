<?php

declare(strict_types=1);

namespace Domain\Sequences\Support\States;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\Work\DurableState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Sequences\Contracts\SequenceRunEvent;
use Domain\Sequences\Events\SequenceEnded;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;

/**
 * An agent following a sequence run, one step at a time. The state keeps the run's steps and the step it is on, moves
 * on when it receives the next step reached, and ends when it receives the run ended; a stop waits on the step in hand.
 *
 * @deprecated
 */
#[StateType('sequences.follow', schemaVersion: 1)]
final class FollowSequenceState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    private bool $isFollowing = true;

    private int $currentStep = 1;

    private readonly string $runId;

    private readonly int $runNumber;

    /**
     * @var list<string>
     */
    private readonly array $steps;

    public function __construct(SequenceRunStart $start)
    {
        $start->run->currentStep();
        $this->runId = $start->run->id;
        $this->runNumber = $start->run->number;
        $this->steps = $start->run->steps;
        $this->currentStep = $start->run->current_step;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->runId, 1);
    }

    public function stateSubject(): RecordIdentity
    {
        return SequenceRun::identityOf($this->runId);
    }

    public function isFinished(): bool
    {
        return ! $this->isFollowing;
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->isFollowing;
    }

    public function instruction(): AgentText
    {
        return $this->stepText();
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SequenceRunEvent || $event->runId === $this->runId;
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        return StateReplyDecision::deny($this->stepText());
    }

    // ----------[ Events ]----------

    public function onSequenceStepReached(SequenceStepReached $event): void
    {
        SequenceRun::resolveStepAt($this->steps, $event->step);
        $this->currentStep = $event->step;
    }

    public function onSequenceEnded(SequenceEnded $event): void
    {
        $this->isFollowing = false;
    }

    // ----------[ Internals ]----------

    private function stepText(): AgentText
    {
        return AgentText::of('sequences.step', [
            'run' => $this->runNumber,
            'step' => $this->currentStep,
            'instruction' => SequenceRun::resolveStepAt($this->steps, $this->currentStep),
        ]);
    }
}
