<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Contracts\Docker;
use App\Docker\Values\Container;
use App\Docker\Values\ContainerStart;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;

/**
 * Docker through its Engine API, on the socket of the agent daemon.
 */
final readonly class DockerService implements Docker
{
    public function __construct(
        private Factory $http,
        #[Config('journal.docker.socket')]
        private string $socket,
    ) {}

    public function startContainer(ContainerStart $start): Container
    {
        // Docker's init runs first in the container, so a stop reaches the command and its finished children are reaped.
        $created = $this->engine()
            ->post('/containers/create?name='.rawurlencode($start->name), [
                'Image' => $start->image,
                'Cmd' => $start->command,
                'HostConfig' => ['Init' => true],
            ])
            ->throw();
        $container = new Container($created->json('Id'), $start->name);

        $this->engine()->post("/containers/{$container->id}/start")->throw();

        return $container;
    }

    public function stopContainer(Container $container): void
    {
        $this->engine()->post("/containers/{$container->id}/stop")->throw();
    }

    private function engine(): PendingRequest
    {
        return $this->http
            ->baseUrl('http://docker')
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $this->socket]]);
    }
}
