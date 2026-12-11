<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StateEffects;

use App\Engine\States\ActorState as AgentState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\StopRequested;
use Illuminate\Database\Eloquent\Model;

/**
 * A state that writes a model row itself, which the state effects check refuses.
 */
final class WritesARecord extends AgentState
{
    public function __construct(private readonly Model $record) {}

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        $this->record->save();

        return StateReplyDecision::delegate();
    }

}
