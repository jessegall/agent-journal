<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\WorkStates;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Work\WorkState;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Fixtures\Hooks\SubjectId;

/**
 * A work state with a work record but no instruction, which the work state contract check refuses.
 */
final class SilentWork extends AgentState implements WorkState
{
    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity('tests.work', SubjectId::of('silent'));
    }

}
