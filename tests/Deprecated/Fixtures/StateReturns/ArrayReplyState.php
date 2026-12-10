<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateReturns;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\SessionEnded;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ToolFinished;
use Generator;

/**
 * A state that answers with arrays and plain values, which the state return check names.
 */
final class ArrayReplyState extends AgentState
{
    public function onEnter(): array
    {
        return [];
    }

    public function onSessionStarted(SessionStarted $input): iterable
    {
        yield ['a line'];

        yield 'a word';
    }

    public function onExit(): void
    {
        $later = fn () => [];
    }

    public function onContextCompacted(ContextCompacted $input): Generator
    {
        yield StateReplyDecision::delegate();
    }

    public function onSessionEnded(SessionEnded $input): Generator
    {
        yield from $this->replies();
    }

    public function onToolFinished(ToolFinished $input): StateReplyDecision
    {
        return StateReplyDecision::delegate();
    }

    /**
     * @return Generator<int, StateReplyDecision>
     */
    private function replies(): Generator
    {
        yield StateReplyDecision::delegate();
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
