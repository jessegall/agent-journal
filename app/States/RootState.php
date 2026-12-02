<?php

declare(strict_types=1);

namespace App\States;

use App\States\Attributes\StateType;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\UniqueState;
use App\States\Decisions\ContextLine;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use App\Support\Inputs\ContextCompacted;
use App\Support\Inputs\SessionStarted;

/**
 * The permanent bottom of every session's stack: it gives the agent the journal's own guide, how and when to run its
 * commands, at each session start and after each compaction, so the agent knows it again whatever its context lost.
 */
#[StateType('core.root', schemaVersion: 1)]
final class RootState extends AgentState implements BaseState, UniqueState
{
    private readonly string $sessionId;

    public function __construct(SessionStart $start)
    {
        $this->sessionId = $start->target->sessionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    // ----------[ Hooks ]----------

    public function onSessionStarted(SessionStarted $input): ContextLine
    {
        return $this->guide();
    }

    public function onContextCompacted(ContextCompacted $input): ContextLine
    {
        return $this->guide();
    }

    // ----------[ Internals ]----------

    private function guide(): ContextLine
    {
        return new ContextLine('core.root.guide');
    }
}
