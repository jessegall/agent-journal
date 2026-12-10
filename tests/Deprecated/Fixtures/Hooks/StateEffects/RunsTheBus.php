<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StateEffects;

use App\Agents\Inputs\StopRequested;
use App\Deprecated\Bus\Contracts\CommandBus as Runner;
use App\Deprecated\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Deprecated\Records\Dtos\RecordPair;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A state that runs a command itself through an aliased import, which the state effects check refuses.
 */
final class RunsTheBus extends AgentState
{
    public function __construct(private readonly Runner $runner) {}

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        $command = new UnlinkRecordsCommand(new RecordPair(new RecordIdentity('tasks.task', '1'), new RecordIdentity('tasks.task', '2')));

        $this->runner->run($command);

        return StateReplyDecision::delegate();
    }
}
