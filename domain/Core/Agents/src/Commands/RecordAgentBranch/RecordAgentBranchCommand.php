<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordAgentBranch;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Records the Git branch the agent works on now; only a report of its driver sends it.
 *
 * @extends AgentCommand<null>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordAgentBranchCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public string $branch,
    ) {}
}
