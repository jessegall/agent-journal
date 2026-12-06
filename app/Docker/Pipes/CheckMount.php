<?php

declare(strict_types=1);

namespace App\Docker\Pipes;

use App\Bus\Contracts\Pipe;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\CreatedContainer;

/**
 * Refuses a container whose mounts Docker reports differ from the ones its start asked for.
 */
final readonly class CheckMount implements Pipe
{
    public function __construct(private DockerApi $docker) {}

    public function handle(CreatedContainer $created): CreatedContainer
    {
        $inspection = $this->docker->inspectContainer($created->container->id);
        $created->start->assertMounts($created->container, $inspection);

        return $created;
    }
}
