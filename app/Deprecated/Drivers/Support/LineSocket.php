<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Support;

use App\Deprecated\Drivers\Exceptions\LineSocketLost;
use App\Deprecated\Drivers\Exceptions\LineTooLong;

/**
 * A connection to a Unix socket that carries lines, such as a kept provider's stdio or the driver owner's control
 * socket: a line written reaches the other side whole, and what the other side writes comes back as whole lines, a
 * partial line kept until its end arrives.
 *
 * @deprecated
 */
final class LineSocket
{
    /**
     * The longest line the journal reads.
     */
    public const int LINE_BYTE_LIMIT = 1_048_576;

    /**
     * How long a connection waits before it tries a socket that is not served yet again.
     */
    private const int CONNECT_RETRY_MICROSECONDS = 100_000;

    /**
     * The seconds one read waits while a single line is awaited.
     */
    private const float READ_PASS_SECONDS = 0.1;

    private string $partial = '';

    /**
     * Whole lines that came in with the one readLine gave and wait for the next read.
     *
     * @var list<string>
     */
    private array $unread = [];

    /**
     * @param  resource  $connection
     */
    private function __construct(
        private readonly string $socket,
        private $connection,
    ) {}

    /**
     * Connects to the socket, waiting at most the seconds for it to be served.
     *
     * @throws LineSocketLost when the socket is not served in time
     */
    public static function connect(string $socket, float $waitSeconds): self
    {
        $connection = self::connectWithin($socket, $waitSeconds);
        stream_set_blocking($connection, false);

        return new self($socket, $connection);
    }

    /**
     * The line socket of a connection a server accepted.
     *
     * @param  resource  $connection
     */
    public static function of(string $socket, $connection): self
    {
        stream_set_blocking($connection, false);

        return new self($socket, $connection);
    }

    /**
     * Writes the line and its line break, all of it.
     *
     * @throws LineSocketLost when the other side no longer reads
     */
    public function writeLine(string $line): void
    {
        $remaining = "{$line}\n";

        while ($remaining !== '') {
            $written = $this->writeSome($remaining);
            $remaining = substr($remaining, $written);
        }
    }

    /**
     * The whole lines the other side wrote within the seconds; none when it wrote no whole line in that time.
     *
     * @return list<string>
     *
     * @throws LineSocketLost when the other side closed its end
     * @throws LineTooLong when a line runs past the limit before its end
     */
    public function readLines(float $waitSeconds): array
    {
        if ($this->unread !== []) {
            return $this->takeUnread();
        }

        $chunk = $this->readSome($waitSeconds);

        return $this->wholeLinesWith($chunk);
    }

    /**
     * The first whole line the other side writes within the seconds.
     *
     * @throws LineSocketLost when no line arrives in time or the other side closed its end
     * @throws LineTooLong
     */
    public function readLine(float $waitSeconds): string
    {
        $lines = $this->linesWithin($waitSeconds);

        if ($lines === []) {
            throw LineSocketLost::at($this->socket, 'no line arrived in time');
        }

        $this->unread = array_slice($lines, 1);

        return $lines[0];
    }

    /**
     * The whole lines the next reads bring within the seconds; none when the other side stays silent.
     *
     * @return list<string>
     *
     * @throws LineSocketLost
     * @throws LineTooLong
     */
    private function linesWithin(float $waitSeconds): array
    {
        $deadline = microtime(true) + $waitSeconds;
        $lines = [];

        while ($lines === [] && microtime(true) < $deadline) {
            $lines = $this->readLines(self::READ_PASS_SECONDS);
        }

        return $lines;
    }

    /**
     * The whole lines the chunk completes, the partial line after them kept until its end arrives.
     *
     * @return list<string>
     *
     * @throws LineTooLong
     */
    private function wholeLinesWith(string $chunk): array
    {
        $this->partial .= $chunk;
        $lines = explode("\n", $this->partial);
        $this->partial = (string) array_pop($lines);

        if ($this->isPartialTooLong()) {
            throw LineTooLong::over(self::LINE_BYTE_LIMIT);
        }

        $written = array_filter($lines, self::isWritten(...));

        return array_values($written);
    }

    /**
     * @return list<string>
     */
    private function takeUnread(): array
    {
        $lines = $this->unread;
        $this->unread = [];

        return $lines;
    }

    /**
     * Closes the connection; a kept provider ends with it.
     */
    public function close(): void
    {
        fclose($this->connection);
    }

    /**
     * @throws LineSocketLost
     */
    private function writeSome(string $bytes): int
    {
        $read = null;
        $write = [$this->connection];
        $except = null;
        stream_select($read, $write, $except, 1);
        $written = @fwrite($this->connection, $bytes);

        if ($written === false) {
            throw LineSocketLost::at($this->socket, 'the other side no longer reads');
        }

        return $written;
    }

    /**
     * @throws LineSocketLost
     */
    private function readSome(float $waitSeconds): string
    {
        $read = [$this->connection];
        $write = null;
        $except = null;
        $seconds = (int) $waitSeconds;
        $microseconds = (int) (($waitSeconds - $seconds) * 1_000_000);
        $readyCount = stream_select($read, $write, $except, $seconds, $microseconds);

        if ($readyCount === 0) {
            return '';
        }

        $chunk = (string) fread($this->connection, 65_536);
        $isClosed = $chunk === '' && feof($this->connection);

        if ($isClosed) {
            throw LineSocketLost::at($this->socket, 'the other side closed its end');
        }

        return $chunk;
    }

    /**
     * The connection to the socket, tried again until it is served or the seconds run out.
     *
     * @return resource
     *
     * @throws LineSocketLost when the socket is not served in time
     */
    private static function connectWithin(string $socket, float $waitSeconds)
    {
        $deadline = microtime(true) + $waitSeconds;
        $connection = self::tryConnect($socket);

        while ($connection === false && microtime(true) < $deadline) {
            usleep(self::CONNECT_RETRY_MICROSECONDS);
            $connection = self::tryConnect($socket);
        }

        if ($connection === false) {
            throw LineSocketLost::at($socket, 'the socket was not served in time');
        }

        return $connection;
    }

    /**
     * The connection to the socket, or false while it is not served.
     *
     * @return resource|false
     */
    private static function tryConnect(string $socket)
    {
        $errorCode = 0;
        $errorText = '';

        return @stream_socket_client("unix://{$socket}", $errorCode, $errorText, 1);
    }

    private function isPartialTooLong(): bool
    {
        return strlen($this->partial) > self::LINE_BYTE_LIMIT;
    }

    private static function isWritten(string $line): bool
    {
        return trim($line) !== '';
    }
}
