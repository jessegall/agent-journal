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
use App\States\StartPayloads\SubagentWaitStart;
use App\Support\Data\RecordIdentity;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A parent's wait on jobs it delegated: it holds the parent from stopping while any of them runs and finishes once
 * they all ended; each job's own outcome reaches the parent on its own.
 */
#[StateType('core.subagents.wait', schemaVersion: 1)]
final class SubagentWaitState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    /**
     * @var list<string>
     */
    private array $waitingJobIds;

    private readonly string $waitKey;

    public function __construct(SubagentWaitStart $start)
    {
        $sorted = $start->jobIds;
        sort($sorted);
        $this->waitingJobIds = $sorted;
        $this->waitKey = substr(hash('sha256', implode(',', $sorted)), 0, 26);
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->waitKey, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(SubagentJob::linkType(), $this->waitingJobIds[0] ?? $this->waitKey);
    }

    public function isFinished(): bool
    {
        return $this->waitingJobIds === [];
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->waitingJobIds !== [];
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some(AgentText::of('core.subagents.waiting', ['jobs' => implode(', ', $this->waitingJobIds)]));
    }

    // ----------[ Events ]----------

    public function onSubagentJobSettled(SubagentJobSettled $event): void
    {
        $waitingJobIds = array_filter(
            $this->waitingJobIds,
            fn (string $jobId) => $jobId !== $event->jobId,
        );

        $this->waitingJobIds = array_values($waitingJobIds);
    }
}
