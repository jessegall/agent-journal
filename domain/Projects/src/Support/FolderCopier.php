<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;

/**
 * Copies a folder of the agents' Docker into a volume whole, and compares the two by their files, in short-lived
 * containers.
 */
final readonly class FolderCopier
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-folder-copy';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/folder-copy/Dockerfile';

    /**
     * The source folder.
     */
    private const string SOURCE_FOLDER = '/source';

    /**
     * The target folder.
     */
    private const string TARGET_FOLDER = '/target';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 3600;

    public function __construct(private ShortLivedContainerRunner $containers) {}

    /**
     * Copies every file, link and mode of the folder into the volume, and says whether the copy ended well.
     */
    public function copy(MountSource $source, string $volume): bool
    {
        return $this->run('copy', $source, $volume, false)->hasExitedWith(0);
    }

    /**
     * Whether the volume holds the same files as the folder: names, link targets, sizes and checksums.
     */
    public function isEqual(MountSource $source, string $volume): bool
    {
        return $this->run('compare', $source, $volume, true)->hasExitedWith(0);
    }

    /**
     * Runs the script in the mode with the folder read only and the volume, and gives how it ended; a copy that runs
     * out of time ended badly.
     */
    private function run(string $mode, MountSource $source, string $volume, bool $isVolumeReadOnly): ContainerResult
    {
        $environment = new EnvironmentVariableBag()->with('MODE', $mode);

        return $this->containers->result(self::IMAGE, self::DOCKERFILE, $environment, [
            $source->readOnlyAt(self::SOURCE_FOLDER),
            Mount::at($volume, self::TARGET_FOLDER, $isVolumeReadOnly),
        ], self::SECONDS_LIMIT);
    }
}
