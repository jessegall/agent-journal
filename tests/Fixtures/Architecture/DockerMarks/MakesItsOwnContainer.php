<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\DockerMarks;

use App\Engine\Docker\DockerClient;
use App\Engine\Docker\Dto\ContainerStart;

/**
 * Goes around DockerService, so what it makes carries neither the label nor the cap.
 */
final readonly class MakesItsOwnContainer
{
    public function make(DockerClient $client, ContainerStart $start): void
    {
        $client->createContainer($start);
        $client->createVolume('kept', []);
    }
}
