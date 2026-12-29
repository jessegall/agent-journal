<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Jobs\DockNewCheckout;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\UndockEndedCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(CreateProjectCheckoutCommand::class)]
final readonly class CreateProjectCheckoutHandler extends CommandHandler
{
    public function __construct(
        private VolumeRoomReader $volumes,
    ) {}

    /**
     * The actor's new checkout, being prepared by its job after the commit; its checkout in any project ends first, as an
     * agent works in one project at a time.
     */
    public function handle(
        CreateProjectCheckoutCommand $command,
        Actor $actor,
        Project $project,
        CreateProjectCheckoutData $data,
    ): Generator {
        $earlier = $project->getActiveCheckoutsOf($actor);

        $checkout = $project->startCheckoutFor(
            $actor,
            $data,
            $this->volumes->lastRoom(),
        );

        yield new PrepareProjectCheckout($command->projectId, $checkout->operation_id);
        yield new DockNewCheckout($checkout->id, $command->inboxId);

        foreach ($earlier as $ended) {
            yield new UndockEndedCheckout($ended->id);
        }

        return $checkout;
    }
}
