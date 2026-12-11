<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\Ticks;

use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Engine\Contracts\Work\TickableState;
use App\Deprecated\States\Engine\Ticks\TickContext;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Attributes\StateTickGuard;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\Engine\Support\Ticks\TickCommandList;
use Tests\Fixtures\Hooks\States\FinishedSubjectList;

/**
 * A ticking state about one subject that asks for nothing, finished once the test has finished that subject.
 */
#[StateTickGuard(guard: ScriptedOccurrenceGuard::class)]
final class TickState extends AgentState implements TickableState, FinishingState, SubjectState
{
    public function __construct(private readonly string $subject, private readonly FinishedSubjectList $hasFinished) {}

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->subject, 1);
    }

    public function isFinished(): bool
    {
        return $this->hasFinished->has($this->subject);
    }


    public function onTick(TickContext $tick): TickCommandList
    {
        return TickCommandList::none();
    }
}
