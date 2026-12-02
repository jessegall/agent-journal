<?php

declare(strict_types=1);

namespace App\States;

use App\States\Attributes\StateType;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Decisions\ContextLine;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use App\Support\Decisions\Decision;
use App\Support\Inputs\ContextCompacted;
use App\Support\Inputs\SessionStarted;
use App\Support\Inputs\ShellCommandRequested;

/**
 * The permanent bottom of every session's stack: it gives the agent the journal's own guide, how and when to run its
 * commands, at each session start and after each compaction, so the agent knows it again whatever its context lost;
 * and it refuses a plain shell line that runs a test or a build, which start_process runs.
 */
#[StateType('core.root', schemaVersion: 1)]
final class RootState extends AgentState implements BaseState, SubjectState, UniqueState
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

    // ----------[ Hooks ]----------

    public function onSessionStarted(SessionStarted $input): ContextLine
    {
        return $this->guide();
    }

    public function onContextCompacted(ContextCompacted $input): ContextLine
    {
        return $this->guide();
    }

    /**
     * A plain shell line with a test or a build in it is refused whole, before any part runs: those go through
     * start_process, one command at a time.
     */
    public function onShellCommandRequested(ShellCommandRequested $input): Decision
    {
        if ($input->command->needsStartProcess()) {
            return Decision::deny('core.root.start_process_only');
        }

        return Decision::delegate();
    }

    // ----------[ Internals ]----------

    private function guide(): ContextLine
    {
        return new ContextLine('core.root.guide');
    }
}
