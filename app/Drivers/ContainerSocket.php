<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Exceptions\ProgramUnreachable;
use App\Engine\Docker\Contracts\DockerService;

/**
 * The unix socket a program's container serves its input and output on: connected once the socket exists, and closed
 * by stopping and removing the container.
 */
final class ContainerSocket
{
    private const int CONNECT_SECONDS = 30;

    private const int STOP_GRACE_SECONDS = 5;

    /**
     * @var resource|null
     */
    private $stream = null;

    public function __construct(
        private readonly string $socketPath,
        private readonly DockerService $docker,
        private readonly string $containerId,
    ) {}

    /**
     * The open stream to the program, connecting when it is not open yet.
     *
     * @return resource
     */
    public function stream()
    {
        if (is_resource($this->stream)) {
            return $this->stream;
        }

        return $this->stream = $this->connect();
    }

    /**
     * Connects to the program's socket, trying again until it answers or the time to connect runs out.
     *
     * @return resource
     */
    private function connect()
    {
        $deadline = time() + self::CONNECT_SECONDS;

        while (time() < $deadline) {
            $stream = @stream_socket_client("unix://{$this->socketPath}", $code, $reason, 1.0);

            if (is_resource($stream)) {
                return $stream;
            }

            usleep(100_000);
        }

        throw ProgramUnreachable::at($this->socketPath);
    }

    /**
     * Closes the stream and stops and removes the container.
     */
    public function close(): void
    {
        if (is_resource($this->stream)) {
            fclose($this->stream);
        }

        $this->docker->stopContainer($this->containerId, self::STOP_GRACE_SECONDS);
        $this->docker->removeContainer($this->containerId);
    }
}
