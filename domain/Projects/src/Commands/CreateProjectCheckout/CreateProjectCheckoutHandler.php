<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\VolumeDiskReader;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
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
     * The actor's new checkout, being prepared by its job after the commit.
     */
    public function handle(CreateProjectCheckoutCommand $command, Actor $actor, Project $project, CreateProjectCheckoutData $data): Generator
    {
        $actorId = $actor->getKey();

        foreach ($project->getActiveCheckoutsOf($actorId) as $ended) {
            $ended->end($project);
        }

        $source = $project->assertCheckoutSource();
        $operation = $project->prepareCheckoutFor($actorId, $data->mode, $source, $this->installation->value(), $this->disk->space(), $this->neededBytes);
        $checkout = ProjectCheckout::create($project, $actorId, $data->mode, $source, $operation);

        yield new PrepareProjectCheckout($command->projectId, $operation->id);

        return $checkout;
    }
}
