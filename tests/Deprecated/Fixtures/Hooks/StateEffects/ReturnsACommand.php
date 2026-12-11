<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StateEffects;

use App\Agents\Inputs\StopRequested;
use App\Deprecated\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Deprecated\Records\Dtos\RecordPair;
use App\Engine\States\ActorState as AgentState;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A state that only constructs and returns a command for its caller to run, which the state effects check allows.
 */
final class ReturnsACommand extends AgentState
{
    public function onStopRequested(StopRequested $input): UnlinkRecordsCommand
    {
        return new UnlinkRecordsCommand(new RecordPair(new RecordIdentity('tasks.task', '1'), new RecordIdentity('tasks.task', '2')));
    }
}
