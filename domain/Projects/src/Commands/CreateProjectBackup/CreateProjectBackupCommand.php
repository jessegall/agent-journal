<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectBackup;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Backs up everything in the project's own folder, encrypted, with its key kept elsewhere; the work runs after the commit.
 */
final readonly class CreateProjectBackupCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
