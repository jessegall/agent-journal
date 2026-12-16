<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Testing\Exceptions\MockServerUnavailable;
use Symfony\Component\Process\Process;

/**
 * A PHP script served on a free local port, standing in for a server a shell script under test calls.
 */
final readonly class MockServer
{
    /**
     * The tries.
     */
    private const int TRIES = 50;

    /**
     * The wait microseconds.
     */
    private const int WAIT_MICROSECONDS = 100_000;

    private function __construct(private Process $process, public int $port) {}

    /**
     * Serves the router script with the environment it reads, once its port answers.
     *
     * @param  string  $router
     * @param  array<string, string>  $environment
     * @return self
     */
    public static function start(string $router, array $environment): self
    {
        $port = self::freePort();
        $process = new Process(['php', '-S', "127.0.0.1:{$port}", $router], null, $environment);

        $process->start();

        for ($try = 0; $try < self::TRIES && ! self::isListening($port); $try++) {
            usleep(self::WAIT_MICROSECONDS);
        }

        return new self($process, $port);
    }

    /**
     * The server's address, with the path added.
     */
    public function address(string $path = ''): string
    {
        return "http://127.0.0.1:{$this->port}{$path}";
    }

    /**
     * Stops serving.
     */
    public function stop(): void
    {
        $this->process->stop();
    }

    /**
     * A port nothing listens on yet.
     */
    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');

        if ($socket === false) {
            throw MockServerUnavailable::noFreePort();
        }

        $name = (string) stream_socket_get_name($socket, false);

        fclose($socket);

        return (int) substr($name, strrpos($name, ':') + 1);
    }

    /**
     * Whether something answers on the port.
     */
    private static function isListening(int $port): bool
    {
        return @fsockopen('127.0.0.1', $port) !== false;
    }
}
