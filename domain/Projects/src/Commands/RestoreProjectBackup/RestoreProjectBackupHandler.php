<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestoreProjectBackup;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\VolumeDiskReader;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(RestoreProjectBackupCommand::class)]
final readonly class RestoreProjectBackupHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The work that restores one of the project's own backups, done by its job after the commit.
     */
    public function handle(RestoreProjectBackupCommand $command, Project $project): Generator
    {
        $backup = $project->getBackup($command->backupId);
        $installationId = $this->installation->value();
        $space = $this->disk->space();

        $operation = $project->startRestoreOf($backup, $installationId, $space, $this->neededBytes);

        $backup->restoreWith($project, $operation);

        yield new RestoreBackupIntoVolume($command->projectId, $operation->id);

        return $operation;
    }
}
