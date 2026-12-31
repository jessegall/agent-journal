<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\DriverSocket;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Override;

/**
 * The line connection to a driver served on its container's socket.
 */
final readonly class SocketConnection implements DriverConnection
{
    public function __construct(private DriverSocket $socket) {}

    #[Override]
    public function write(string $line): void
    {
        new SocketWriter($this->socket)->write($line."\n");
    }

    #[Override]
    public function readLine(): Option
    {
        $stream = $this->socket->stream();
        $pieces = [];

        // PHP gives up on a socket that is silent for a while, also in the middle of a line. A driver is silent for as long
        // as its agent thinks, so only the end of the connection ends the wait.

        do {
            $piece = fgets($stream);

            if ($piece !== false) {
                $pieces[] = $piece;
            }

            $isWhole = $piece !== false && str_ends_with($piece, "\n");
        } while (! $isWhole && ! feof($stream) && stream_get_meta_data($stream)['timed_out']);

        if ($pieces === []) {
            return None::create();
        }

        return new Some(rtrim(implode($pieces), "\n"));
    }

    #[Override]
    public function hasLineBefore(CarbonImmutable $moment): bool
    {
        $stream = $this->socket->stream();

        // A signal ends the wait early, and then the time that is left is waited for once more.
        do {
            $read = [$stream];
            $write = null;
            $except = null;
            $left = max(0, (int) CarbonImmutable::now()->diffInMicroseconds($moment));
            $ready = @stream_select($read, $write, $except, 0, $left);
        } while ($ready === false && $moment->isFuture());

        return (int) $ready > 0;
    }

    #[Override]
    public function endInput(): void
    {
        new SocketWriter($this->socket)->end();
    }

    #[Override]
    public function letGo(): void
    {
        $this->close();
    }

    #[Override]
    public function close(): void
    {
        $this->socket->close();
    }
}
