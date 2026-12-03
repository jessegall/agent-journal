<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Data\AgentText;
use App\Agents\Events\SubagentJobSettled;
use App\Agents\Events\SubagentOriginDelivered;
use App\Agents\Models\SubagentJob;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SubagentStart;
use App\Support\Data\RecordIdentity;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A parent's wait on one job it delegated: while the child works it asks nothing of the parent; once the job ends the
 * parent is told of the outcome until a turn delivered it, and then the state finishes.
 */
#[StateType('core.subagents.job', schemaVersion: 1)]
final class SubagentState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    private bool $hasEnded = false;

    private bool $wasDelivered = false;

    private readonly string $jobId;

    public function __construct(SubagentStart $start)
    {
        $this->jobId = $start->jobId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->jobId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(SubagentJob::linkType(), $this->jobId);
    }

    public function isFinished(): bool
    {
        return $this->hasEnded && $this->wasDelivered;
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->hasEnded && ! $this->wasDelivered;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some(AgentText::of('core.subagents.outcome_ready', ['job' => $this->jobId]));
    }

    // ----------[ Events ]----------

    public function onSubagentJobSettled(SubagentJobSettled $event): void
    {
        if ($event->jobId === $this->jobId) {
            $this->hasEnded = true;
        }
    }

    /**
     * An outcome reaches the parent only after the job ended; a brief delivered to the child before then is not it.
     */
    public function onSubagentOriginDelivered(SubagentOriginDelivered $event): void
    {
        if ($event->jobId === $this->jobId && $this->hasEnded) {
            $this->wasDelivered = true;
        }
    }
}
