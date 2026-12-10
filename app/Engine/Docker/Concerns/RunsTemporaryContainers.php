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
 *
 * @deprecated
 */
trait RunsTemporaryContainers
{
    /**
     * @template TResult
     *
     * @param  Closure(Container): TResult  $work
     * @return TResult
     */
    public function withTemporaryContainer(ContainerStart $start, Closure $work): mixed
    {
        $container = $this->startContainer($start);

        try {
            return $work($container);
        } finally {
            $this->removeContainer($container->id);
        }
    }

    abstract public function startContainer(ContainerStart $start): Container;

    abstract public function removeContainer(string $containerId): void;
}
