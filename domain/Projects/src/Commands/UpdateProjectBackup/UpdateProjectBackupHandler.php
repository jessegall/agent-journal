<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProjectBackup;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\UpdateProjectBackupData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;

#[Handles(UpdateProjectBackupCommand::class)]
final readonly class UpdateProjectBackupHandler extends CommandHandler
{
    /**
     * The backup with how its test restore went.
     */
    public function handle(Project $project, ProjectBackup $backup, UpdateProjectBackupData $data): ProjectBackup
    {
        $backup->updateWith($project, $data);

        return $backup;
    }
}
