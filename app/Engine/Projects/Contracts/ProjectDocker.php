<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Options\Option;

/**
 * A project folder's own Docker: the folder an agent's container reaches it through, and who holds it.
 */
interface ProjectDocker
{
    /**
     * The folder to mount at the agent's project-docker socket, or none when the start is not an eligible writer of a
     * project that allows Docker.
     *
     * @param  ProgramStartOptions  $start
     * @return Option<string>
     */
    public function directoryFor(ProgramStartOptions $start): Option;

    /**
     * Records that the start's container is the folder's live writer.
     */
    public function register(ProgramStartOptions $start, string $containerId): void;

    /**
     * Lets go of the project Docker the container held, before the container is removed.
     */
    public function beforeRemoval(string $containerId): void;
}
