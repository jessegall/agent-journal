<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProject;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Resources\ProjectResource;

/**
 * Creates a project with the next project number.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class CreateProjectCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateProjectData $data,
    ) {}
}
