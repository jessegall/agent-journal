<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectStorage;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Makes a place for a project's files: a volume of its own, written down before Docker is sent the request for it.
 */
final readonly class CreateProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
