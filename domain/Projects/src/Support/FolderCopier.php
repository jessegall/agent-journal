<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Docker\Dtos\Mount;
use Illuminate\Support\Str;

/**
 * Copies a folder of the agents' Docker into a volume whole, and compares the two by their files, in short-lived
 * containers.
 */
final readonly class FolderCopier
{
    private const string IMAGE = 'journal-folder-copy';

    private const string DOCKERFILE = 'domain/Projects/resources/folder-copy/Dockerfile';

    private const string SOURCE_FOLDER = '/source';

    private const string TARGET_FOLDER = '/target';

    private const int SECONDS_LIMIT = 3600;

    public function __construct(private DockerService $docker) {}

    /**
     * Copies every file, link and mode of the folder into the volume, and says whether the copy ended well.
     */
    public function copy(string $source, string $volume): bool
    {
        return $this->run('copy', $source, $volume, false) === 0;
    }

    /**
     * Whether the volume holds the same files as the folder: names, link targets, sizes and checksums.
     */
    public function isEqual(string $source, string $volume): bool
    {
        return $this->run('compare', $source, $volume, true) === 0;
    }

    /**
     * Runs the script in the mode with the folder read only and the volume, and gives its exit code.
     */
    private function run(string $mode, string $source, string $volume, bool $isVolumeReadOnly): int
    {
        $this->docker->buildImage(new DockerImage(self::IMAGE, base_path(self::DOCKERFILE)));

        $start = ContainerStart::from([
            'image' => self::IMAGE,
            'name' => self::IMAGE.'-'.Str::lower((string) Str::ulid()),
            'command' => [],
            'environment' => [
                'MODE' => $mode,
            ],
            'mounts' => [
                Mount::from(['source' => $source, 'target' => self::SOURCE_FOLDER, 'isReadOnly' => true]),
                Mount::from(['source' => $volume, 'target' => self::TARGET_FOLDER, 'isReadOnly' => $isVolumeReadOnly]),
            ],
            'workingFolder' => '/',
        ]);

        return $this->docker->withTemporaryContainer($start, $this->exitCodeOf(...));
    }

    /**
     * The exit code of the container once it ended.
     */
    private function exitCodeOf(Container $container): int
    {
        return $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);
    }
}
