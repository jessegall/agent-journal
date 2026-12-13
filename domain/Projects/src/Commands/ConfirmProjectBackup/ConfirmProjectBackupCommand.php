<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ConfirmProjectBackup;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\ConfirmProjectBackupData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;

/**
 * Keeps where a written backup lies, its digest, the reference of its key and its disk.
 */
final readonly class ConfirmProjectBackupCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Target(ProjectBackup::class)]
        public string $backupId,
        public ConfirmProjectBackupData $data,
    ) {}
}
