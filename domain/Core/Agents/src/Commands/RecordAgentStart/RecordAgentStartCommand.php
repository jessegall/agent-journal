<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordAgentStart;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Records how far the start of an agent for an inbox is; only the agent's own states and turns send it.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class RecordAgentStartCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public StartObservation $observation,
    ) {}
}
