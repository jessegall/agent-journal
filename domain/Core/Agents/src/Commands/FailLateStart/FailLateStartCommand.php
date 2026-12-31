<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\FailLateStart;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Models\AgentStart;

/**
 * Fails a start whose time to begin is over, and says whether it did.
 *
 * @extends Command<bool>
 */
#[InternalCommand]
final readonly class FailLateStartCommand extends Command
{
    public function __construct(
        #[Target(AgentStart::class)]
        public string $agentStartId,
        public string $reason,
    ) {}
}
