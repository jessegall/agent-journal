<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordAgentSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\AgentSession;

#[Handles(RecordAgentSessionCommand::class)]
final readonly class RecordAgentSessionHandler extends CommandHandler
{
    /**
     * Records the agent's session on the driver, with the id the provider gave it.
     */
    public function handle(Actor $agent, RecordAgentSessionCommand $command): AgentSession
    {
        return AgentSession::record($agent, $command->driver, $command->providerSessionId);
    }
}
