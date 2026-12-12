<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\ProgramSocket;
use App\Engine\Drivers\Contracts\ProgramConnection;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The line connection to a program served on its container's socket.
 */
final readonly class SocketConnection implements ProgramConnection
{
    public function __construct(private ProgramSocket $socket) {}

    /**
     * Writes a line to the program.
     */
    #[Override]
    public function write(string $line): void
    {
        fwrite($this->socket->stream(), $line."\n");
    }

    #[Override]
    public function readLine(): Option
    {
        $line = fgets($this->socket->stream());

        if ($line === false) {
            return None::create();
        }

        return new Some(rtrim($line, "\n"));
    }

    #[Override]
    public function endInput(): void
    {
        stream_socket_shutdown($this->socket->stream(), STREAM_SHUT_WR);
    }

    /**
     * Closes the connection and ends the program's container.
     */
    #[Override]
    public function close(): void
    {
        $this->socket->close();
    }
}
