<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ConfirmProjectBackup;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ConfirmProjectBackupData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;

#[Handles(ConfirmProjectBackupCommand::class)]
final readonly class ConfirmProjectBackupHandler extends CommandHandler
{
    /**
     * The backup with where it lies, its digest, its key and its disk.
     */
    public function handle(Project $project, ProjectBackup $backup, ConfirmProjectBackupData $data): ProjectBackup
    {
        $backup->confirm($project, $data);

        return $backup;
    }
}
