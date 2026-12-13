<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UnlinkProjectStorage;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Ends the journal's access to a project's folder without touching the files in it.
 */
final readonly class UnlinkProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $storageId,
    ) {}
}
