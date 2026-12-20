<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\DriverProcessOptions;

/**
 * What a domain adds to the container an agent's driver runs in, such as a Docker of the project it works in.
 */
interface ContainerExtension
{
    /**
     * The container with what the domain adds to it for the start, each folder it mounts made first; the same one when the
     * domain adds nothing.
     */
    public function extend(ContainerStart $container, DriverProcessOptions $start): ContainerStart;

    /**
     * Makes what it added ready to use, before each turn in the running container.
     */
    public function prepareTurn(DriverProcessOptions $start, string $containerId): void;

    /**
     * Lets go of what the container used, before it is removed.
     */
    public function beforeRemoval(string $containerId): void;
}
