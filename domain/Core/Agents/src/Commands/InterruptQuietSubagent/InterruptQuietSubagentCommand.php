<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\InterruptQuietSubagent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Marks a native child interrupted whose driver went quiet about it without a stop.
 *
 * @extends AgentCommand<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class InterruptQuietSubagentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
