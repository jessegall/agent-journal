<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\LoseAgentSession;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\AgentSession;

#[Handles(LoseAgentSessionCommand::class)]
final readonly class LoseAgentSessionHandler extends CommandHandler
{
    public function handle(LoseAgentSessionCommand $command, AgentSession $session): void
    {
        $session->lose();
    }
}
