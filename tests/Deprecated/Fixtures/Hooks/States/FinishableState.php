<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\States;

use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Fixtures\Hooks\SubjectId;

/**
 * A state about one subject that is finished once the test has finished that subject.
 */
class FinishableState extends AgentState implements UniqueSubjectState, FinishingState, SubjectState
{
    public function __construct(private readonly string $subject, private readonly FinishedSubjectList $hasFinished) {}

    public function subject(): SubjectReference
    {
        return new SubjectReference(SubjectId::of($this->subject), 1);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity('tests.subject', SubjectId::of($this->subject));
    }

    public function isFinished(): bool
    {
        return $this->hasFinished->has($this->subject);
    }

}
