<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordAgentStart;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(RecordAgentStartCommand::class)]
final readonly class RecordAgentStartHandler extends CommandHandler
{
    /**
     * Records what was seen on the agent's start for the inbox.
     */
    public function handle(RecordAgentStartCommand $command, Actor $actor, InboxContract $inbox): void
    {
        AgentStart::record($actor, $inbox, $command->observation);
    }
}
