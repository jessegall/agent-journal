<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DismissSubagent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Takes a subagent whose work is over out of the lists.
 *
 * @extends AgentCommand<AgentResource>
 */
#[Atomic]
#[PageCommand]
final readonly class DismissSubagentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
