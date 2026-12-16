<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\ProgramSocket;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Projects\Contracts\ProjectDocker;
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
     * @param  list<ProjectDocker>  $projectDockers  the project Dockers to let go of the container before it is removed
     */
    public function __construct(
        private UnixSocket $socket,
        private DockerService $docker,
        private string $containerId,
        private array $projectDockers = [],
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

        foreach ($this->projectDockers as $projects) {
            $projects->beforeRemoval($this->containerId);
        }

        $this->docker->stopContainer($this->containerId, self::STOP_GRACE_SECONDS);

        $this->docker->removeContainer($this->containerId);
    }
}
