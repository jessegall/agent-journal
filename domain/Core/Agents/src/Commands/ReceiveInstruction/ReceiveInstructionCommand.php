<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReceiveInstruction;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentAssignmentResource;

/**
 * Records that a child agent received a message of its parent about its work.
 *
 * @extends Command<AgentAssignmentResource>
 */
#[InternalCommand]
final readonly class ReceiveInstructionCommand extends Command
{
    public function __construct(
        #[Target(AgentAssignment::class)]
        public string $assignmentId,
        public string $messageId,
    ) {}
}
