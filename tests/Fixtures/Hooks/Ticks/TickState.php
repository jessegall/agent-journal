<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\Ticks;

use App\States\Contracts\Work\FinishingState;
use App\Contracts\Work\TickableState;
use App\Engine\Ticks\TickContext;
use App\States\AgentState;
use App\States\Attributes\Ticks;
use App\States\References\SubjectReference;
use App\Support\Ticks\TickCommands;
use Tests\Fixtures\Hooks\States\FinishedSubjects;

/**
 * A ticking state about one subject that asks for nothing, finished once the test has finished that subject.
 */
#[Ticks(guard: ScriptedOccurrenceGuard::class)]
final class TickState extends AgentState implements TickableState, FinishingState
{
    public function __construct(private readonly string $subject, private readonly FinishedSubjects $hasFinished) {}

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->subject, 1);
    }

    public function isFinished(): bool
    {
        return $this->hasFinished->has($this->subject);
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    public function onTick(TickContext $tick): TickCommands
    {
        return TickCommands::none();
    }
}
