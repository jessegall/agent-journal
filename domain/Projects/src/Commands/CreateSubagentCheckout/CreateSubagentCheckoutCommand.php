<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateSubagentCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\CreateSubagentCheckoutData;
use Domain\Projects\Resources\ProjectCheckoutResource;

/**
 * Gives a subagent the folder it works in: a share of the checkout its parent's run mounted, or a copy of that
 * project on a branch of its own.
 *
 * @extends ProjectCommand<ProjectCheckoutResource>
 */
final readonly class CreateSubagentCheckoutCommand extends ProjectCommand implements InternalCommand
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        #[Target(Actor::class)]
        public string $childActorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateSubagentCheckoutData $data,
    ) {}
}
