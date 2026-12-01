<?php

declare(strict_types=1);

namespace App\Docker\Contracts;

use App\Docker\Values\Container;
use App\Docker\Values\ContainerStart;

/**
 * The journal's way to Docker: it starts and stops the containers agents run in.
 */
interface Docker
{
    /**
     * Starts a container from the image under the name, and returns the running container.
     */
    public function startContainer(ContainerStart $start): Container;

    /**
     * Stops the container; a container that is already stopped stays stopped.
     */
    public function stopContainer(Container $container): void;
}
