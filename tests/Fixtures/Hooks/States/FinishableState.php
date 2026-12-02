<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\States;

use App\States\Contracts\Work\FinishingState;
use App\States\AgentState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\References\SubjectReference;
use App\Support\RecordIdentity;
use Tests\Fixtures\Hooks\SubjectIds;

/**
 * A state about one subject that is finished once the test has finished that subject.
 */
class FinishableState extends AgentState implements UniqueSubjectState, FinishingState
{
    public function __construct(private readonly string $subject, private readonly FinishedSubjects $hasFinished) {}

    public function subject(): SubjectReference
    {
        return new SubjectReference(SubjectIds::of($this->subject), 1);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity('tests.subject', SubjectIds::of($this->subject));
    }

    public function isFinished(): bool
    {
        return $this->hasFinished->has($this->subject);
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
