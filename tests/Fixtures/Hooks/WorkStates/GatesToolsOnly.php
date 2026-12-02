<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\WorkStates;

use App\States\AgentState;
use App\Support\Decisions\Decision;
use App\Support\Inputs\FileEditRequested;
use Tests\Support\TestText;

/**
 * A passive state that only gates file edits, which names no work record and owes no instruction.
 */
final class GatesToolsOnly extends AgentState
{
    public function onFileEditRequested(FileEditRequested $input): Decision
    {
        return Decision::deny(TestText::of('Edits wait.'));
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
