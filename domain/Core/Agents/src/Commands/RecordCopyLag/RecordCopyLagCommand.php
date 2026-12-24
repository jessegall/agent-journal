<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordCopyLag;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Data\CopyLagData;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Records how far the agent's own copy of the project lies behind; only a report of its driver sends it.
 *
 * @extends AgentCommand<null>
 */
#[InternalCommand]
final readonly class RecordCopyLagCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public CopyLagData $lag,
    ) {}
}
