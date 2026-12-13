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
        $checkout = $project->createCheckoutFor($actor->getKey(), $data->mode, $this->installation->value(), $this->disk->space(), $this->neededBytes);

        yield new PrepareProjectCheckout($command->projectId, $checkout->operation_id);

        return $checkout;
    }
}
