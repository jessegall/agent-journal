<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\DriverSocket;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\ContainerExtension;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * The socket of a driver that runs as its container's own command: closing it stops and removes the container and its folder.
 */
final readonly class ContainerSocket implements DriverSocket
{
    private const int STOP_GRACE_SECONDS = 5;

    /**
     * @param  UnixSocket  $socket
     * @param  DockerService  $docker
     * @param  string  $containerId
     * @param  Filesystem  $files
     * @param  string  $folder  the folder the container shares with the journal for this driver alone
     * @param  list<ContainerExtension>  $extensions  what lets go of the container before it is removed
     */
    public function __construct(
        private UnixSocket $socket,
        private DockerService $docker,
        private string $containerId,
        private Filesystem $files,
        private string $folder,
        private array $extensions = [],
    ) {}

    #[Override]
    public function stream()
    {
        return $this->socket->stream();
    }

    #[Override]
    public function close(): void
    {
        $this->socket->close();

        foreach ($this->extensions as $extension) {
            $extension->beforeRemoval($this->containerId);
        }

        $this->docker->stopContainer($this->containerId, self::STOP_GRACE_SECONDS);

        $this->docker->removeContainer($this->containerId);

        $this->files->deleteDirectory($this->folder);
    }
}
