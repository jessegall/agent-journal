<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use Illuminate\Filesystem\Filesystem;

/**
 * Moves the files of an agent container's scratch folder into the container that replaces it, through the folder both
 * share with the journal.
 */
final readonly class ScratchFolderCopier
{
    /**
     * The folder.
     */
    public const string FOLDER = '/projects/scratch';

    /**
     * The archive.
     */
    private const string ARCHIVE = 'scratch.tar';

    /**
     * The packing.
     */
    private const string PACKING = 'scratch.tar.packing';

    /**
     * The unpack command.
     */
    private const string UNPACK_COMMAND = 'journal-scratch-unpack';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 600;

    public function __construct(
        private DockerService $docker,
        private Filesystem $files,
    ) {}

    /**
     * Packs the container's scratch folder into the shared folder, once and before the container goes; a stopped container
     * is started for it.
     */
    public function pack(ContainerInspection $container, string $sharedFolder): void
    {
        if ($this->files->exists("{$sharedFolder}/".self::ARCHIVE)) {
            return;
        }

        $this->startStopped($container);

        if ($this->packFolder($container->id)) {
            $this->keepPacked($sharedFolder);
        }
    }

    /**
     * Unpacks files packed before into the container's scratch folder; the archive stays until every file arrived, so a copy
     * that stopped halfway runs again at the next start.
     */
    public function unpack(string $containerId, string $sharedFolder): void
    {
        if (! $this->files->exists("{$sharedFolder}/".self::ARCHIVE)) {
            return;
        }

        $this->run($containerId, [self::UNPACK_COMMAND, Mount::DRIVER_STDIO_FOLDER.'/'.self::ARCHIVE, self::FOLDER]);
    }

    /**
     * Starts the container when it is stopped, so a command can run in it.
     */
    private function startStopped(ContainerInspection $container): void
    {
        if (! $container->isRunning()) {
            $this->docker->startCreated($container->id);
        }
    }

    /**
     * Packs the scratch folder into a file that is not yet the archive, and says whether tar ended well.
     */
    private function packFolder(string $containerId): bool
    {
        $command = [
            'tar',
            '-C',
            self::FOLDER,
            '-cf',
            Mount::DRIVER_STDIO_FOLDER.'/'.self::PACKING,
            '.',
        ];

        return $this->run($containerId, $command) === 0;
    }

    /**
     * Makes the packed file the archive, once it arrived in the shared folder.
     */
    private function keepPacked(string $sharedFolder): void
    {
        $packing = "{$sharedFolder}/".self::PACKING;

        if ($this->files->exists($packing)) {
            $this->files->move($packing, "{$sharedFolder}/".self::ARCHIVE);
        }
    }

    /**
     * Runs the command in the container as the agent's user and gives its exit code.
     *
     * @param  string  $containerId
     * @param  list<string>  $command
     * @return int
     */
    private function run(string $containerId, array $command): int
    {
        $exec = ExecStart::inContainerFolder($command, new EnvironmentVariableBag());
        $execId = $this->docker->createExec($containerId, $exec);

        $this->docker->runDetachedExec($execId);

        return $this->docker->waitForExec($execId, self::SECONDS_LIMIT);
    }
}
