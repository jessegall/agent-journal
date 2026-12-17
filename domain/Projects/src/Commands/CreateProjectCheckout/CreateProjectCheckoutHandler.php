<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Jobs\DockNewCheckout;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(CreateProjectCheckoutCommand::class)]
final readonly class CreateProjectCheckoutHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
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
        $working = Project::query()->withActiveCheckoutOf($actor->getKey())->get()->values()->all();
        $source = $project->checkoutSource();
        $heldLocks = StorageLock::query()->heldNear($source->location, $source->identity)->get()->all();

        $checkout = $project->startCheckoutFor(
            $actor,
            $data,
            $working,
            $heldLocks,
            $this->installation->value(),
            $this->disk->space(),
            $this->neededBytes,
        );

        yield new PrepareProjectCheckout($command->projectId, $checkout->operation_id);
        yield new DockNewCheckout($checkout->id, $command->inboxId);

        return $checkout;
    }
}
