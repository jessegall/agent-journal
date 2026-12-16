<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\GrantProjectDocker;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Projects\Models\Project;

/**
 * Makes an agent's container the live writer of its project folder's own Docker.
 */
final readonly class GrantProjectDockerCommand extends Command
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $storageId,
        public string $containerId,
    ) {}
}
