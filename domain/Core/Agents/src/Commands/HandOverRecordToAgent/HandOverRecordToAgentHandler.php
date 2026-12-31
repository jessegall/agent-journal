<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\HandOverRecordToAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(HandOverRecordToAgentCommand::class)]
final readonly class HandOverRecordToAgentHandler extends CommandHandler
{
    /**
     * Hands the record over to the agent, unless it has it already.
     *
     * @param  HandOverRecordToAgentCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, TransferRecordCommand>
     */
    public function handle(HandOverRecordToAgentCommand $command, Actor $actor): Generator
    {
        if (Agent::awaitsRecord($actor, $command->record, $command->agentActorId)) {
            yield new TransferRecordCommand($command->record->toText(), $command->agentActorId);
        }
    }
}
