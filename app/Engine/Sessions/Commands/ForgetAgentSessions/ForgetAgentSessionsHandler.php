<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ForgetAgentSessions;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\AgentSession;

#[Handles(ForgetAgentSessionsCommand::class)]
final readonly class ForgetAgentSessionsHandler extends CommandHandler
{
    /**
     * Forgets each session of the agent.
     */
    public function handle(ForgetAgentSessionsCommand $command): void
    {
        foreach (AgentSession::query()->forActorId($command->actorId)->lockForUpdate()->get() as $session) {
            $session->forget();
        }
    }
}
