<?php

declare(strict_types=1);

namespace App\Docker\Contracts;

use App\Docker\Data\ExecInspection;
use App\Docker\ExecConnection;
use App\Docker\Values\Container;
use App\Docker\Values\ContainerStart;
use App\Docker\Values\PartControllerTarget;

/**
 * The journal's way to Docker: it builds the images agents run on, and starts and stops their containers.
 */
interface DockerService
{
    /**
     * Builds the image from its Dockerfile, with the Dockerfile's folder as the build's context.
     */
    public function buildImage(DockerImage $image): void;

    /**
     * Starts a container from the image under the name, and returns the running container.
     */
    public function startContainer(ContainerStart $start): Container;

    /**
     * The container under the name, running or not, if Docker holds one.
     */
    public function findNamed(string $name): Container|null;

    /**
     * Whether the container of the id still runs.
     */
    public function isRunning(string $containerId): bool;

    /**
     * Stops the container of the id; a container that is already stopped stays stopped.
     */
    public function stopContainer(string $containerId): void;

    /**
     * What the container printed so far, its output and its errors in the order they came.
     */
    public function outputOf(string $containerId): string;

    /**
     * Waits until the container's command ends, at most the seconds given, and answers its exit code.
     */
    public function waitForExit(string $containerId, int $seconds): int;

    /**
     * The exit code of a container that stopped; none while it runs.
     */
    public function exitCodeOf(string $containerId): int|null;

    /**
     * Removes the container of the id, stopping it first when it still runs.
     */
    public function removeContainer(string $containerId): void;

    /**
     * Makes, without starting it, the exec of the part controller in the target's container, run as root with no
     * terminal, no input and a fixed environment; the exec's id.
     */
    public function createController(PartControllerTarget $target): string;

    /**
     * Sends the start of the exec on its own connection; the caller awaits the daemon's upgrade apart from it.
     */
    public function attachExec(string $execId): ExecConnection;

    /**
     * What the daemon says of the exec now.
     */
    public function inspectExec(string $execId): ExecInspection;
}
