<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AssignSubagent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Makes the child agent the journal subagent of the parent and keeps the receipt of the work; a repeated request gives
 * back the first receipt.
 *
 * @extends Command<AgentAssignmentResource>
 */
final readonly class AssignSubagentCommand extends Command implements InternalCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $parentActorId,
        #[Target(Actor::class)]
        public string $childActorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public string $messageId,
        public AssignmentReceiptData $data,
    ) {}
}
