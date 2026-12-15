<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\VolumeDiskReader;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Jobs\DockNewCheckout;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Models\StorageOperation;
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
        $actorId = $actor->getKey();

        foreach (Project::query()->withActiveCheckoutOf($actorId)->get() as $working) {
            $working->endCheckoutsOf($actorId);
        }

        $source = $project->checkoutSource();
        $operation = $this->operationOn($project, $source, $actorId, $data);

        $checkout = ProjectCheckout::create($project, $actor, $source, $operation, $data);

        yield new PrepareProjectCheckout($command->projectId, $operation->id);
        yield new DockNewCheckout($checkout->id, $actorId);

        return $checkout;
    }

    /**
     * The work that prepares the checkout on the source, refused while another actor writes near it.
     */
    private function operationOn(
        Project $project,
        ProjectStorage $source,
        string $actorId,
        CreateProjectCheckoutData $data,
    ): StorageOperation {
        $heldLocks = StorageLock::query()->heldNear($source->location, $source->identity)->get()->all();
        $installationId = $this->installation->value();
        $space = $this->disk->space();

        return $project->prepareCheckoutFor(
            $actorId,
            $data->mode,
            $source,
            $heldLocks,
            $installationId,
            $space,
            $this->neededBytes,
        );
    }
}
