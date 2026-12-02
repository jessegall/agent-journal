<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Counting\States;

use App\States\Contracts\Work\FinishingState;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\References\SubjectReference;
use App\Support\Decisions\Decision;
use App\Support\Inputs\StopRequested;
use Tests\Fixtures\Domains\Counting\Events\SubjectSeen;
use Tests\Support\TestText;

/**
 * A test state that counts the facts of its subject it receives, keeps the agent from stopping until it received as many as
 * its limit, and is finished then.
 */
#[StateType('counting.count_facts', schemaVersion: 1)]
final class CountFactsState extends AgentState implements FinishingState
{
    private int $received = 0;

    public function __construct(private readonly string $subject, private readonly int $limit) {}

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->subject, 1);
    }

    public function isFinished(): bool
    {
        return $this->received >= $this->limit;
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): Decision
    {
        return Decision::deny(TestText::of("Count {$this->subject} first."));
    }

    // ----------[ Events ]----------

    public function onSubjectSeen(SubjectSeen $fact): void
    {
        if ($fact->subject === $this->subject) {
            $this->received++;
        }
    }
}
