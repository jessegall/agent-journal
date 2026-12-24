<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestoreProjectBackup;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(RestoreProjectBackupCommand::class)]
final readonly class RestoreProjectBackupHandler extends CommandHandler
{
    public function __construct(
        private VolumeRoomReader $volumes,
    ) {}

    /**
     * The work that restores one of the project's own backups, done by its job after the commit.
     */
    public function handle(RestoreProjectBackupCommand $command, Project $project, ProjectBackup $backup): Generator
    {
        $operation = $project->startRestoreOf($backup, $this->volumes->room());

        $backup->restoreWith($project, $operation);

        yield new RestoreBackupIntoVolume($command->projectId, $operation->id);

        return $operation;
    }
}
