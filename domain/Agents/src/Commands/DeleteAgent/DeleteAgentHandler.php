<?php

declare(strict_types=1);

namespace Domain\Agents\Commands\DeleteAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Agents\Models\Agent;

#[Handles(DeleteAgentCommand::class)]
final readonly class DeleteAgentHandler extends CommandHandler
{
    /**
     * Deletes the agent.
     */
    public function handle(Agent $agent): void
    {
        $agent->delete();
    }
}
