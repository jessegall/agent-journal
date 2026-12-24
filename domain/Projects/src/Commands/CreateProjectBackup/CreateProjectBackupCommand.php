<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectBackup;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectBackupResource;

/**
 * Backs up everything in the project's own folder, encrypted, with its key kept elsewhere; the work runs after the commit.
 *
 * @extends ProjectCommand<ProjectBackupResource>
 */
#[PageCommand(outcome: PageOutcome::NewRecord)]
#[Policy(Project::class, Authorize::Use)]
final readonly class CreateProjectBackupCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
