<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestoreProjectBackup;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Resources\StorageOperationResource;

/**
 * Restores a backup into a new volume beside the project's current files, for the owner to look at.
 *
 * @extends ProjectCommand<StorageOperationResource>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(Project::class, Authorize::Update)]
final readonly class RestoreProjectBackupCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectBackup::class)]
        public string $backupId,
    ) {}
}
