<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

/**
 * Reaches a Docker other than the agents' one through its socket.
 */
interface SocketDockers
{
    /**
     * The Docker that answers at the socket; asking it starts nothing.
     */
    public function at(string $socket): CleanableDocker;
}
