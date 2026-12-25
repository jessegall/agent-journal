<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CleanUpSubagent;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\CleanUpSubagentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Removes what a subagent leaves behind, such as its copy of the project, on request of a user or of an agent above it.
 *
 * @extends AgentCommand<AgentResource>
 */
#[PageCommand]
#[Policy(Agent::class, Authorize::Update)]
final readonly class CleanUpSubagentCommand extends AgentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public CleanUpSubagentData $data,
    ) {}
}
