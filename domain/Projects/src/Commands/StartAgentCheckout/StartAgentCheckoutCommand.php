<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartAgentCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\StartAgentCheckoutData;
use Domain\Projects\Resources\ProjectCheckoutResource;

/**
 * Gives a child agent the folder it works in: a share of the checkout its parent's run mounted, or a copy of that
 * project on a branch of its own.
 *
 * @extends ProjectCommand<Option<ProjectCheckoutResource>>
 */
#[InternalCommand]
final readonly class StartAgentCheckoutCommand extends ProjectCommand
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        #[Target(Actor::class)]
        public string $childActorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public StartAgentCheckoutData $data,
    ) {}
}
