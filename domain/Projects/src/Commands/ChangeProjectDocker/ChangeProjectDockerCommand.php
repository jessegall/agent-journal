<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ChangeProjectDocker;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Projects\Data\ChangeProjectDockerData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Lets the project's agents use the project's own Docker, or turns it off.
 *
 * @extends Command<ProjectResource>
 */
final readonly class ChangeProjectDockerCommand extends Command
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public ChangeProjectDockerData $data,
    ) {}
}
