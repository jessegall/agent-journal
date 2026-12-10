<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Exceptions\ProgramUnreachable;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\ProgramConnection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The line connection to a program served on a unix socket in its container: it connects once the socket is there,
 * and closing it stops and removes the container.
 */
final class SocketConnection implements ProgramConnection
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
     * Writes a line to the program.
     */
    public function write(string $line): void
    {
        fwrite($this->stream(), $line."\n");
    }

    public function readLine(): Option
    {
        $line = fgets($this->stream());

        if ($line === false) {
            return None::create();
        }

        return new Some(rtrim($line, "\n"));
    }

    public function endInput(): void
    {
        stream_socket_shutdown($this->stream(), STREAM_SHUT_WR);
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

    /**
     * Gives the open stream to the container, connecting when it is not open yet.
     *
     * @return resource
     */
    private function stream()
    {
        if (is_resource($this->stream)) {
            return $this->stream;
        }

        $deadline = time() + self::CONNECT_SECONDS;

        while (time() < $deadline) {
            $stream = @stream_socket_client("unix://{$this->socketPath}", $code, $reason, 1.0);

            if (is_resource($stream)) {
                return $this->stream = $stream;
            }

            usleep(100_000);
        }

        throw ProgramUnreachable::at($this->socketPath);
    }
}
