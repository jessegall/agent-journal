<?php

declare(strict_types=1);

namespace App\Docker\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Pipes\CheckMount;
use App\Docker\Pipes\CreateContainer;
use App\Docker\Pipes\StartContainer;

/**
 * Starts a container from its start: creates it, checks its mounts and starts it, and undoes each step that ran when
 * the work it belongs to rolls back.
 *
 * @implements PipelineDefinition<ContainerStart, Container>
 */
final readonly class StartContainerPipeline implements PipelineDefinition
{
    public string $input = ContainerStart::class;

    public string $output = Container::class;

    public function pipes(): array
    {
        return [
            CreateContainer::class,
            CheckMount::class,
            StartContainer::class,
        ];
    }
}
