<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\DriverSocket;
use App\Drivers\Exceptions\DriverUnreachable;

/**
 * Writes to a driver's socket until every byte is taken.
 */
final readonly class SocketWriter
{
    public function __construct(private DriverSocket $socket) {}

    /**
     * Writes the bytes whole; refused once the socket takes no more of them.
     */
    public function write(string $bytes): void
    {
        $length = strlen($bytes);
        $written = 0;

        while ($written < $length) {
            $taken = (int) @fwrite($this->socket->stream(), substr($bytes, $written));

            if ($taken === 0) {
                throw DriverUnreachable::writeFailed();
            }

            $written += $taken;
        }
    }

    /**
     * Ends what is written, so the driver reads to the end; refused when the socket is gone.
     */
    public function end(): void
    {
        if (! @stream_socket_shutdown($this->socket->stream(), STREAM_SHUT_WR)) {
            throw DriverUnreachable::writeFailed();
        }
    }
}
