<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ForceSubagentCleanUp;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Removes what a subagent leaves behind whatever is lost with it. Only a user can.
 *
 * @extends AgentCommand<AgentResource>
 */
#[PageCommand]
#[Policy(Agent::class, Authorize::Update)]
final readonly class ForceSubagentCleanUpCommand extends AgentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
