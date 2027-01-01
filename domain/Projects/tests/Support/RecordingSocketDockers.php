<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Contracts\CleanableDocker;
use App\Engine\Docker\Contracts\SocketDockers;
use Override;
use Tests\Drivers\SeenDocker;

/**
 * Hands out a made-up Docker for each socket, and keeps what was asked of each.
 */
final class RecordingSocketDockers implements SocketDockers
{
    /**
     * @var array<string, SeenDocker> keyed by the socket
     */
    public array $dockers = [];

    /**
     * Each call made to any of them, in order.
     *
     * @var list<string>
     */
    public array $calls = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function at(string $socket): CleanableDocker
    {
        return new RecordingDocker($this, $this->dockerAt($socket));
    }

    /**
     * The made-up Docker of the socket.
     */
    public function dockerAt(string $socket): SeenDocker
    {
        return $this->dockers[$socket] ??= new SeenDocker();
    }
}
