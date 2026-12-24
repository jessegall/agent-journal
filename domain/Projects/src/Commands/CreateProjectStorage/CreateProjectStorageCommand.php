<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectStorage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Makes a place for a project's files: a volume of its own, written down before Docker is sent the request for it.
 *
 * @extends ProjectCommand<ProjectResource>
 */
#[PageCommand(outcome: PageOutcome::NewRecord)]
#[Policy(Project::class, Authorize::Update)]
final readonly class CreateProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
