<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\ShortLivedContainerRunner;
use Domain\Projects\Dtos\ProjectBackupReport;
use Illuminate\Container\Attributes\Config;

/**
 * Backs up a folder or volume of the agents' Docker into the backups folder, in a short-lived container without network
 * that reads the source and writes only the backup.
 */
final readonly class ProjectBackupRunner
{
    private const string IMAGE = 'journal-project-backup';

    private const string DOCKERFILE = 'domain/Projects/resources/backup/Dockerfile';

    private const string SOURCE_FOLDER = '/source';

    private const string BACKUPS_FOLDER = '/backups';

    private const int SECONDS_LIMIT = 3600;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        #[Config('journal.projects.backups_folder')]
        private string $backupsFolder,
    ) {}

    /**
     * What the script printed backing up the source under the name.
     */
    public function backUp(string $source, string $name): ProjectBackupReport
    {
        $environment = [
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
}
