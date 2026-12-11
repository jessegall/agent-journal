<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\TerminalConnection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A program's terminal served on its container's socket: what is typed goes in as it is, and what it paints comes
 * back as raw bytes.
 */
final readonly class SocketTerminal implements TerminalConnection
{
    private const int CHUNK_BYTES = 8192;

    private const int MICROSECONDS = 1_000_000;

    public function __construct(private ContainerSocket $socket) {}

    /**
     * Types the text into the terminal.
     */
    public function type(string $text): void
    {
        fwrite($this->socket->stream(), $text);
    }

    public function readScreen(float $seconds): Option
    {
        $stream = $this->socket->stream();
        $read = [$stream];
        $write = null;
        $except = null;
        $whole = (int) $seconds;
        $part = (int) (($seconds - $whole) * self::MICROSECONDS);

        $ready = stream_select($read, $write, $except, $whole, $part);

        if ($ready === 0) {
            return new Some('');
        }

        $bytes = fread($stream, self::CHUNK_BYTES);

        $isClosed = $bytes === false || ($bytes === '' && feof($stream));

        if ($isClosed) {
            return None::create();
        }

        return new Some($bytes);
    }

    /**
     * Closes the terminal and ends the program's container.
     */
    public function close(): void
    {
        $this->socket->close();
    }
}
