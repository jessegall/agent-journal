<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\WorkStates;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\FileEditRequested;
use Tests\Deprecated\Support\TestText;

/**
 * A passive state that only gates file edits, which names no work record and owes no instruction.
 */
final class GatesToolsOnly extends AgentState
{
    public function onFileEditRequested(FileEditRequested $input): StateReplyDecision
    {
        return StateReplyDecision::deny(TestText::of('Edits wait.'));
    }

}
