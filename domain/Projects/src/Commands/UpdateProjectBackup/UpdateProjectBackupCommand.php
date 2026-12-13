<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProjectBackup;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\UpdateProjectBackupData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;

/**
 * Keeps how the test restore of a backup went.
 */
final readonly class UpdateProjectBackupCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Target(ProjectBackup::class)]
        public string $backupId,
        public UpdateProjectBackupData $data,
    ) {}
}
