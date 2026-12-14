<?php

declare(strict_types=1);

namespace App\Engine\Docker\Concerns;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use Closure;

/**
 * Removes a temporary Docker container after its caller finishes with it.
 *
 * @phpstan-require-implements DockerService
 */
trait RunsTemporaryContainers
{
    /**
     * Runs the work in a container started for it and removes the container afterwards. The container carries a label, so one
     * whose work broke off is found and removed later.
     *
     * @template TResult
     *
     * @param  ContainerStart  $start
     * @param  Closure(Container): TResult  $work
     * @return TResult
     */
    public function withTemporaryContainer(ContainerStart $start, Closure $work): mixed
    {
        $container = $this->startContainer($start->asTemporary());

        try {
            return $work($container);
        } finally {
            $this->removeContainer($container->id);
        }
    }

    /**
     * Creates and starts a container as the start describes.
     */
    abstract public function startContainer(ContainerStart $start): Container;

    /**
     * Removes the container.
     */
    abstract public function removeContainer(string $containerId): void;
}
