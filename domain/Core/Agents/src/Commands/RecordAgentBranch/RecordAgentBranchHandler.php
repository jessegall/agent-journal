<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordAgentBranch;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(RecordAgentBranchCommand::class)]
final readonly class RecordAgentBranchHandler extends CommandHandler
{
    /**
     * Has the agent work on the branch.
     */
    public function handle(RecordAgentBranchCommand $command, Agent $agent): void
    {
        $agent->moveToBranch($command->branch);
    }
}
