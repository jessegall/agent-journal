<?php

declare(strict_types=1);

namespace App\Docker\Contracts;

use App\Docker\Data\ContainerUsage;
use App\Docker\Data\MachineCapacity;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\ContainerSummary;
use App\Docker\Dtos\ExecStart;
use App\Docker\Dtos\ExecState;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Docker\ExecOutput;

/**
 * The Docker Engine API the journal talks to: each method is one request that either does what it says or throws, and
 * cleans up nothing; a pipeline's undo recovers what an earlier step made.
 */
interface DockerApi
{
    /**
     * Builds the image from its Dockerfile.
     *
     * @throws ImageBuildFailed when a step of the build reports an error
     */
    public function buildImage(DockerImage $image): void;

    /**
     * Whether the daemon holds an image under the name.
     */
    public function hasImage(string $name): bool;

    /**
     * Creates the container under its name without starting it, labelled with the digest of its start, and returns the
     * id Docker gave it.
     */
    public function createContainer(ContainerStart $start): string;

    /**
     * Starts the created container.
     */
    public function startContainer(string $containerId): void;

    /**
     * What Docker reports of the container now: its state, config and mounts.
     */
    public function inspectContainer(string $containerId): ContainerInspection;

    /**
     * The container under the name, running or not, if Docker holds one.
     */
    public function findContainer(string $name): ContainerInspection|null;

    /**
     * Stops the container; one that is gone already is as stopped as it gets.
     */
    public function stopContainer(string $containerId): void;

    /**
     * Kills the container; one that is gone or no longer running has nothing left to kill.
     */
    public function killContainer(string $containerId): void;

    /**
     * What the container printed so far, its output and its errors in the order they came.
     */
    public function containerLogs(string $containerId): string;

    /**
     * Every container the daemon holds, running or not.
     *
     * @return list<ContainerSummary>
     */
    public function listContainers(): array;

    /**
     * The container's last lines of output and errors, at most the number given.
     */
    public function recentLogs(string $containerId, int $lineLimit): string;

    /**
     * Waits until the container's command ends, at most the seconds given, and returns its exit code.
     */
    public function waitForContainer(string $containerId, int $seconds): int;

    /**
     * Removes the container; one that is gone already counts as removed.
     */
    public function removeContainer(string $containerId): void;

    /**
     * Removes the container only when it is not running.
     */
    public function removeStopped(string $containerId): void;

    /**
     * The container's current processor and memory use.
     */
    public function containerUsage(string $containerId): ContainerUsage;

    /**
     * The processors and memory of the machine Docker runs on.
     */
    public function machineCapacity(): MachineCapacity;

    /**
     * The id the Docker daemon reports for itself.
     */
    public function daemonId(): string;

    /**
     * Prepares a command to run inside the running container, and returns the run's id.
     */
    public function createExec(string $containerId, ExecStart $start): string;

    /**
     * Starts the exec with its output attached and hands back the stream.
     */
    public function attachExec(string $execId): ExecOutput;

    /**
     * Starts the exec without waiting for it or reading its output.
     */
    public function startDetachedExec(string $execId): void;

    /**
     * Whether the exec still runs, and its exit code once it ended.
     */
    public function inspectExec(string $execId): ExecState;
}
