<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AssignSubagent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Makes the child agent the journal subagent of the parent, sends it the work and keeps the receipt; a repeated request gives
 * back the first receipt.
 *
 * @extends Command<AgentAssignmentResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class AssignSubagentCommand extends Command
{
    public function __construct(
        #[Target(Agent::class)]
        public string $parentId,
        #[Target(Agent::class)]
        public string $childId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public string $work,
        public AssignmentReceiptData $data,
    ) {}
}
