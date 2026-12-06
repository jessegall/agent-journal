<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\AgentProjectAssignment;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class FailAgentRestartHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentRestartResolver $restart,

        // ----------[ Dependencies ]----------

        private AgentProjectAssignment $assignment,

    ) {}

    public function handle(FailAgentRestartCommand $command): void
    {
        $restart = $this->restart->lockedForSettlement($command->restartId)->resolve();

        if ($restart->stage->isOpen()) {
            $change = $restart->project_change;
            $restored = $change !== null && $this->assignment->restore($restart->agent_id, $change);
            $restart->fail($command->reason, $restored);
        }
    }
}
