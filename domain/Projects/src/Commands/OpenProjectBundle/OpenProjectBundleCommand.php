<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\OpenProjectBundle;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectBundleResource;

/**
 * Reserves a bundle for a project owned by the requesting user.
 *
 * @extends ProjectCommand<ProjectBundleResource>
 */
#[InternalCommand]
final readonly class OpenProjectBundleCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public OpenProjectBundleData $data,
    ) {}
}
