<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\Ticks;

use App\States\Contracts\Work\SubjectState;
use App\States\Engine\Contracts\Work\TickableState;
use App\States\Engine\Ticks\TickContext;
use App\States\AgentState;
use App\States\Attributes\StateTickGuard;
use App\States\References\SubjectReference;
use App\States\Engine\Support\Ticks\TickCommandList;

/**
 * A ticking state whose tick answers what the test's script says for its subject.
 */
#[StateTickGuard(guard: ScriptedOccurrenceGuard::class)]
final class ScriptedTickState extends AgentState implements TickableState, SubjectState
{
    public function __construct(private readonly string $subject, private readonly TickScript $script) {}

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->subject, 1);
    }

    public function onTick(TickContext $tick): TickCommandList
    {
        return $this->script->tick($this->subject, $tick);
    }

}
