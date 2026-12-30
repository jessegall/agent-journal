<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\SwitchAgentAbilities;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Switches what a user lets an agent do.
 *
 * @extends AgentCommand<AgentResource>
 */
#[Atomic]
#[PageCommand]
#[Policy(Agent::class, Authorize::Update)]
final readonly class SwitchAgentAbilitiesCommand extends AgentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public SwitchAgentAbilitiesData $data,
    ) {}
}
