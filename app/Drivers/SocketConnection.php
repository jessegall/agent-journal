<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\ProgramSocket;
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
        new SocketWriter($this->socket)->write($line."\n");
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
        new SocketWriter($this->socket)->end();
    }

    #[Override]
    public function close(): void
    {
        $this->socket->close();
    }
}
