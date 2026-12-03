<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Data\AgentText;
use App\Agents\Events\SubagentJobSettled;
use App\Agents\Models\SubagentJob;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\References\SubjectReference;
use App\States\StartPayloads\ReportToParentStart;
use App\Support\Data\RecordIdentity;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A child's duty to report on the job its parent delegated: it waits on the child until the job ends, and only then
 * finishes, so the child cannot stop with its report owed.
 */
#[StateType('core.subagents.report', schemaVersion: 1)]
final class ReportToParentState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    private bool $hasEnded = false;

    private readonly string $jobId;

    public function __construct(ReportToParentStart $start)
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
        return $this->hasEnded;
    }

    public function isWaitingOnAgent(): bool
    {
        return ! $this->hasEnded;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some(AgentText::of('core.subagents.report_owed', ['job' => $this->jobId]));
    }

    // ----------[ Events ]----------

    public function onSubagentJobSettled(SubagentJobSettled $event): void
    {
        if ($event->jobId === $this->jobId) {
            $this->hasEnded = true;
        }
    }
}
