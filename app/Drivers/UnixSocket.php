<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\ProgramSocket;
use App\Drivers\Exceptions\ProgramUnreachable;
use Override;

/**
 * The Unix socket a program serves inside a container that outlives it, such as an agent's turn: closing it leaves the
 * container running.
 */
final class UnixSocket implements ProgramSocket
{
    /**
     * The connect seconds.
     */
    private const int CONNECT_SECONDS = 30;

    /**
     * @var resource|null
     */
    private $stream = null;

    public function __construct(private readonly string $socketPath) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stream()
    {
        if (is_resource($this->stream)) {
            return $this->stream;
        }

        return $this->stream = $this->connect();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function close(): void
    {
        if (is_resource($this->stream)) {
            fclose($this->stream);
        }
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
}
