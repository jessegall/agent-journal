<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Dto\ProjectBackupReport;
use Domain\Projects\Resources\ProjectBackupResource;
use Illuminate\Container\Attributes\Config;

/**
 * Backs up a folder or volume of the agents' Docker into the backups folder, and restores a backup once to compare it, in
 * short-lived containers without network that read the source and write only the backup or the test volume.
 */
final readonly class ProjectBackupRunner
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-project-backup';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/backup/Dockerfile';

    /**
     * The source folder.
     */
    private const string SOURCE_FOLDER = '/source';

    /**
     * The backups folder.
     */
    private const string BACKUPS_FOLDER = '/backups';

    /**
     * The restore folder.
     */
    private const string RESTORE_FOLDER = '/restore';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 3600;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private DockerService $docker,
        private InstallationId $installation,
        #[Config('journal.projects.backups_folder')]
        private string $backupsFolder,
    ) {}

    /**
     * What the script printed backing up the source under the name.
     */
    public function backUp(string $source, string $name): ProjectBackupReport
    {
        $environment = new EnvironmentVariableBag()
            ->with('JOB', 'backup')
            ->with('SOURCE', self::SOURCE_FOLDER)
            ->with('BACKUPS', self::BACKUPS_FOLDER)
            ->with('NAME', $name);

        return $this->reportOf($environment, [
            Mount::readOnly($source, self::SOURCE_FOLDER),
            Mount::writable($this->backupsFolder, self::BACKUPS_FOLDER),
        ]);
    }

    /**
     * What the script printed restoring the backup, opened with the key, into a new volume and comparing it with the
     * source; the volume is deleted afterwards.
     */
    public function testRestore(string $source, ProjectBackupResource $backup, string $key): ProjectBackupReport
    {
        $reservation = VolumeReservation::of(
            $this->installation->value(),
            $backup->storageId,
            $backup->id,
            VolumePurpose::RestoreTest,
        );

        $volume = $this->docker->ensureVolume($reservation);
        $removal = VolumeRemoval::from(['volume' => VolumeInspectionData::fromVolumeInspection($volume)]);

        $sourceMount = Mount::readOnly($source, self::SOURCE_FOLDER);

        try {
            return $this->restoreInto(
                $volume->name,
                $backup,
                $key,
                new EnvironmentVariableBag()->with('SOURCE', self::SOURCE_FOLDER),
                [
                    $sourceMount,
                ],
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
        $result = $this->containers->resultWithoutNetwork(
            self::IMAGE,
            self::DOCKERFILE,
            $environment,
            $mounts,
            self::SECONDS_LIMIT,
        );

        return ProjectBackupReport::fromPrinted($result->output);
    }
}
