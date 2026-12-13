<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\ProgramSocket;
use App\Engine\Docker\Contracts\DockerService;
use Override;

/**
 * The socket of a program that runs as its container's own command: closing it stops and removes the container.
 */
final readonly class ContainerSocket implements ProgramSocket
{
    private const int STOP_GRACE_SECONDS = 5;

    public function __construct(
        private UnixSocket $socket,
        private DockerService $docker,
        private string $containerId,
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

        $this->docker->stopContainer($this->containerId, self::STOP_GRACE_SECONDS);

        $this->docker->removeContainer($this->containerId);
    }
}
