<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DismissAgent;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Takes a child agent whose work is over out of the lists.
 *
 * @extends AgentCommand<AgentResource>
 */
#[Atomic]
#[PageCommand]
#[Policy(Agent::class, Authorize::Dismiss)]
final readonly class DismissAgentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
