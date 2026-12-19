<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\ProgramSocket;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\ContainerExtension;
use Override;

/**
 * The socket of a program that runs as its container's own command: closing it stops and removes the container.
 */
final readonly class ContainerSocket implements ProgramSocket
{
    /**
     * The stop grace seconds.
     */
    private const int STOP_GRACE_SECONDS = 5;

    /**
     * @param  UnixSocket  $socket
     * @param  DockerService  $docker
     * @param  string  $containerId
     * @param  list<ContainerExtension>  $extensions  what lets go of the container before it is removed
     */
    public function __construct(
        private UnixSocket $socket,
        private DockerService $docker,
        private string $containerId,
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
    }
}
