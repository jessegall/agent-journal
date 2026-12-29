<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RetireAgent;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Has the journal clean up after a child agent nobody needs any more; it never forces that.
 *
 * @extends AgentCommand<AgentResource>
 */
#[InternalCommand]
final readonly class RetireAgentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public CleanUpAgentData $data = new CleanUpAgentData(),
    ) {}
}
