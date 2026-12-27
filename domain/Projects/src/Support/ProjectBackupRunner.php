<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Dto\ProjectBackupReport;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Resources\ProjectBackupResource;
use Illuminate\Container\Attributes\Config;

/**
 * Backs up a folder or volume of the agents' Docker into the backups folder, and restores a backup once to compare it, in
 * short-lived containers without network that read the source and write only the backup or the test volume.
 */
final readonly class ProjectBackupRunner
{
    private const string IMAGE = 'journal-project-backup';

    private const string DOCKERFILE = 'domain/Projects/resources/backup/Dockerfile';

    private const string SOURCE_FOLDER = '/source';

    private const string BACKUPS_FOLDER = '/backups';

    private const string RESTORE_FOLDER = '/restore';

    private const int SECONDS_LIMIT = 3600;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private DockerService $docker,
        private InstallationId $installation,
        #[Config('projects.backups_folder')]
        private string $backupsFolder,
    ) {}

    /**
     * What the script printed backing up the source under the name.
     */
    public function backUp(MountSource $source, string $name): ProjectBackupReport
    {
        $environment = new EnvironmentVariableBag()
            ->with('JOB', 'backup')
            ->with('SOURCE', self::SOURCE_FOLDER)
            ->with('BACKUPS', self::BACKUPS_FOLDER)
            ->with('NAME', $name);

        return $this->reportOf($environment, [
            $source->readOnlyAt(self::SOURCE_FOLDER),
            Mount::writable($this->backupsFolder, self::BACKUPS_FOLDER),
        ]);
    }

    /**
     * What the script printed restoring the backup, opened with the key, into a new volume and comparing it with the
     * source; the volume is deleted afterwards.
     */
    public function testRestore(MountSource $source, ProjectBackupResource $backup, string $key): ProjectBackupReport
    {
        $reservation = VolumeReservation::of(
            $this->installation->value(),
            $backup->storageId,
            $backup->id,
            StoragePurpose::RestoreTest->value,
        );

        $volume = $this->docker->ensureVolume($reservation);
        $removal = new VolumeRemoval(VolumeInspectionData::fromVolumeInspection($volume));

        $sourceMount = $source->readOnlyAt(self::SOURCE_FOLDER);

        try {
            return $this->restoreInto(
                $volume->name,
                $backup,
                $key,
                new EnvironmentVariableBag()->with('SOURCE', self::SOURCE_FOLDER),
                [$sourceMount],
            );
        } finally {
            $this->docker->removeVolume($removal);
        }
    }

    /**
     * What the script printed restoring the backup, opened with the key, into the volume, for the owner to look at.
     */
    public function restore(string $volume, ProjectBackupResource $backup, string $key): ProjectBackupReport
    {
        return $this->restoreInto($volume, $backup, $key, new EnvironmentVariableBag(), []);
    }

    /**
     * What the restore script printed for the backup and the volume, with the environment and mounts of a comparison.
     *
     * @param  string  $volume
     * @param  ProjectBackupResource  $backup
     * @param  string  $key
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $comparisonMounts
     * @return ProjectBackupReport
     */
    private function restoreInto(
        string $volume,
        ProjectBackupResource $backup,
        string $key,
        EnvironmentVariableBag $environment,
        array $comparisonMounts,
    ): ProjectBackupReport {
        $backupPath = self::BACKUPS_FOLDER.'/'.$backup->location->get();

        $restore = $environment
            ->with('JOB', 'restore')
            ->with('BACKUP', $backupPath)
            ->with('DIGEST', $backup->digest->get())
            ->with('RESTORE', self::RESTORE_FOLDER)
            ->with('KEY', $key);

        return $this->reportOf($restore, [
            Mount::readOnly($this->backupsFolder, self::BACKUPS_FOLDER),
            Mount::writable($volume, self::RESTORE_FOLDER),
            ...$comparisonMounts,
        ]);
    }

    /**
     * What a container of the backup image printed with the values and mounts, without network.
     *
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @return ProjectBackupReport
     */
    private function reportOf(EnvironmentVariableBag $environment, array $mounts): ProjectBackupReport
    {
        $start = ContainerStart::shortLived(self::IMAGE, $environment, $mounts)->withoutNetwork();
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        return ProjectBackupReport::fromPrinted($this->containers->run($container)->output);
    }
}
