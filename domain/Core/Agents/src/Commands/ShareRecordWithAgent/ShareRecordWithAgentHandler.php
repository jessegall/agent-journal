<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ShareRecordWithAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(ShareRecordWithAgentCommand::class)]
final readonly class ShareRecordWithAgentHandler extends CommandHandler
{
    /**
     * Shares the record, which the actor or one of the agents below it has, with the agent.
     */
    public function handle(ShareRecordWithAgentCommand $command, Actor $actor): void
    {
        Agent::shareRecordWith($actor, $command->record, $command->agentActorId);
    }
}
