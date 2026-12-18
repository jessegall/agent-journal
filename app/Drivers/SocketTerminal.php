<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\ProgramSocket;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A program's terminal served on its container's socket: what is typed goes in as it is, and what it paints comes
 * back as raw bytes.
 */
final readonly class SocketTerminal implements TerminalConnection
{
    /**
     * The chunk bytes.
     */
    private const int CHUNK_BYTES = 8192;

    /**
     * The microseconds.
     */
    private const int MICROSECONDS = 1_000_000;

    public function __construct(private ProgramSocket $socket) {}

    /**
     * Types the text into the terminal.
     */
    #[Override]
    public function type(string $text): void
    {
        fwrite($this->socket->stream(), $text);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readScreen(float $seconds): Option
    {
        $stream = $this->socket->stream();

        if (! self::isReadableWithin($stream, $seconds)) {
            return new Some('');
        }

        return self::chunkOf($stream);
    }

    /**
     * Whether the stream has something to read before the seconds run out.
     *
     * @param  resource  $stream
     * @param  float  $seconds
     * @return bool
     */
    private static function isReadableWithin($stream, float $seconds): bool
    {
        $read = [$stream];
        $write = null;
        $except = null;
        $whole = (int) $seconds;
        $segment = (int) (($seconds - $whole) * self::MICROSECONDS);

        return stream_select($read, $write, $except, $whole, $segment) !== 0;
    }

    /**
     * The next chunk the stream holds, or none once the program closed it.
     *
     * @param  resource  $stream
     * @return Option<string>
     */
    private static function chunkOf($stream): Option
    {
        $bytes = fread($stream, self::CHUNK_BYTES);
        $isClosed = $bytes === false || (Option::fromText($bytes)->isEmpty() && feof($stream));

        if ($isClosed) {
            return None::create();
        }

        return new Some($bytes);
    }

    /**
     * Closes the terminal and ends the program's container.
     */
    #[Override]
    public function close(): void
    {
        $this->socket->close();
    }
}
