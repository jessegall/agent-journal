<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\DriverSocket;
use App\Drivers\Exceptions\DriverUnreachable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Sleep;
use Override;

/**
 * The Unix socket a driver serves inside a container that outlives it, such as an agent's turn: closing it leaves the
 * container running.
 */
final class UnixSocket implements DriverSocket
{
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
     * Whether the driver answers right now, tried once; the connection is then the one its stream gives.
     */
    public function isAnswering(): bool
    {
        $stream = $this->tryToConnect();

        if (is_resource($stream)) {
            $this->stream = $stream;
        }

        return is_resource($stream);
    }

    /**
     * One try to connect to the driver's socket.
     *
     * @return resource|false
     */
    private function tryToConnect()
    {
        return @stream_socket_client("unix://{$this->socketPath}", $code, $reason, 1.0);
    }

    /**
     * Connects to the driver's socket, trying again until it answers or the time to connect runs out.
     *
     * @return resource
     */
    private function connect()
    {
        $deadline = CarbonImmutable::now()->addSeconds(self::CONNECT_SECONDS);

        while ($deadline->isFuture()) {
            $stream = $this->tryToConnect();

            if (is_resource($stream)) {
                return $stream;
            }

            Sleep::for(100)->milliseconds();
        }

        throw DriverUnreachable::at($this->socketPath);
    }
}
