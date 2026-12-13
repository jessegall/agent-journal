<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\Dtos\VolumeRemoval;
use App\Engine\Docker\Dtos\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Docker\ShortLivedContainerRunner;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Dtos\ProjectBackupReport;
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
        #[Config('journal.projects.backups_folder')]
        private string $backupsFolder,
    ) {}

    /**
     * What the script printed backing up the source under the name.
     */
    public function backUp(string $source, string $name): ProjectBackupReport
    {
        $environment = [
            'JOB' => 'backup',
            'SOURCE' => self::SOURCE_FOLDER,
            'BACKUPS' => self::BACKUPS_FOLDER,
            'NAME' => $name,
        ];

        $mounts = [
            Mount::readOnly($source, self::SOURCE_FOLDER),
            Mount::writable($this->backupsFolder, self::BACKUPS_FOLDER),
        ];

        $printed = $this->containers->printedWithoutNetwork(
            self::IMAGE,
            self::DOCKERFILE,
            $environment,
            $mounts,
            self::SECONDS_LIMIT,
        );

        return ProjectBackupReport::fromPrinted($printed);
    }

    /**
     * What the script printed restoring the backup, opened with the key, into a new volume and comparing it with the
     * source; the volume is deleted afterwards.
     */
    public function testRestore(string $source, ProjectBackupResource $backup, string $key): ProjectBackupReport
    {
        $installationId = $this->installation->value();

        $reservation = VolumeReservation::of(
            $installationId,
            $backup->storageId,
            $backup->id,
            VolumePurpose::RestoreTest,
        );

        $volume = $this->docker->ensureVolume($reservation);
        $removal = VolumeRemoval::from(['volume' => VolumeInspectionData::fromVolumeInspection($volume)]);

        try {
            return $this->restoreInto($source, $volume->name, $backup->location->get(), $key);
        } finally {
            $this->docker->removeVolume($removal);
        }
    }

    /**
     * What the restore script printed for the backup and the volume.
     */
    private function restoreInto(string $source, string $volume, string $location, string $key): ProjectBackupReport
    {
        $backupPath = self::BACKUPS_FOLDER."/{$location}";

        $environment = [
            'JOB' => 'restore-test',
            'SOURCE' => self::SOURCE_FOLDER,
            'BACKUP' => $backupPath,
            'RESTORE' => self::RESTORE_FOLDER,
            'KEY' => $key,
        ];

        $mounts = [
            Mount::readOnly($source, self::SOURCE_FOLDER),
            Mount::readOnly($this->backupsFolder, self::BACKUPS_FOLDER),
            Mount::writable($volume, self::RESTORE_FOLDER),
        ];

        $printed = $this->containers->printedWithoutNetwork(
            self::IMAGE,
            self::DOCKERFILE,
            $environment,
            $mounts,
            self::SECONDS_LIMIT,
        );

        return ProjectBackupReport::fromPrinted($printed);
    }
}
