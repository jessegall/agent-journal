<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\CleanableDocker;
use App\Engine\Docker\Contracts\SocketDockers;
use App\Engine\Settings\Contracts\InstallationId;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Override;

/**
 * Reaches a Docker with the same client as the agents' one, on another socket.
 */
final readonly class ClientSocketDockers implements SocketDockers
{
    public function __construct(
        private Factory $http,
        private Filesystem $files,
        private InstallationId $installation,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function at(string $socket): CleanableDocker
    {
        $client = new DockerClient($this->http, $this->files, $this->installation, $socket);

        return new SocketDocker($client);
    }
}
