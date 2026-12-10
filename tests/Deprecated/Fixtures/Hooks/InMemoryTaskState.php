<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\StopRequested;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Agents\Dtos\AgentText;
use Tests\Deprecated\Support\TestText;

/**
 * A pretend task state for hook tests: it works on one task of the in-memory tasks and is finished once that task is
 * no longer started.
 */
final class InMemoryTaskState extends AgentState implements UniqueSubjectState, FinishingState, SubjectState, WaitingState, InstructingState
{
    public function __construct(
        private readonly int $number,
        private readonly int $runNumber,
        private readonly InMemoryTaskStore $tasks,
    ) {}

    public function subject(): SubjectReference
    {
        return new SubjectReference(SubjectId::of((string) $this->number), $this->runNumber);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity('tests.task', SubjectId::of((string) $this->number));
    }

    public function isFinished(): bool
    {
        return ! $this->tasks->isStarted($this->number);
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->tasks->isStarted($this->number);
    }

    public function instruction(): AgentText
    {
        return TestText::of("Work on task {$this->number}, run {$this->runNumber}.");
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        $text = "Task {$this->number} still needs work: finish it or record why it is blocked.";

        return StateReplyDecision::deny(TestText::of($text));
    }
}
