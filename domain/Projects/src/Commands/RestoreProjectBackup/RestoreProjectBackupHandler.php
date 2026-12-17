<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestoreProjectBackup;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Data\ReserveVolumeData;
use Domain\Projects\Dto\Installation;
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
        $installation = Installation::of($this->installation);
        $space = $this->disk->space();

        $data = ReserveVolumeData::from(['neededBytes' => $this->neededBytes]);

        $operation = $project->startRestoreOf($backup, $installation, $space, $data);

        $backup->restoreWith($project, $operation);

        yield new RestoreBackupIntoVolume($command->projectId, $operation->id);

        return $operation;
    }
}
