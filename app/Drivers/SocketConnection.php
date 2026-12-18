<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\ProgramSocket;
use App\Drivers\Exceptions\ProgramUnreachable;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * The line connection to a program served on its container's socket.
 */
final readonly class SocketConnection implements ProgramConnection
{
    public function __construct(private ProgramSocket $socket) {}

    #[Override]
    public function write(string $line): void
    {
        $bytes = $line."\n";

        while (Option::fromValue($bytes)->isDefined()) {
            $written = fwrite($this->socket->stream(), $bytes);

            if ($written === false || $written === 0) {
                throw ProgramUnreachable::writeFailed();
            }

            $bytes = substr($bytes, $written);
        }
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

    #[Override]
    public function close(): void
    {
        $this->socket->close();
    }
}
