<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\UpdateAgent;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Changes an agent's name, whether a child agent stays once its work is over, or whether it takes new tasks.
 *
 * @extends AgentCommand<AgentResource>
 */
#[Atomic]
#[PageCommand]
#[Policy(Agent::class, Authorize::Update)]
final readonly class UpdateAgentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public UpdateAgentData $data,
    ) {}
}
