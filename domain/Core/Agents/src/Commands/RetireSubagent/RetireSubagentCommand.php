<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RetireSubagent;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Has the journal clean up after a subagent nobody needs any more; it never forces that.
 *
 * @extends AgentCommand<AgentResource>
 */
#[InternalCommand]
final readonly class RetireSubagentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
