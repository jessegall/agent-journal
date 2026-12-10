<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Concerns\RunsTemporaryContainers;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Contracts\DockerService as DockerServiceContract;
use App\Engine\Docker\Data\ContainerUsage;
use App\Engine\Docker\Data\MachineCapacity;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerInspection;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\ExecStart;
use App\Engine\Docker\Dtos\ExecState;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\Exceptions\ExecStreamFailed;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\MountsRefused;
use App\Engine\Docker\DockerClient;
use App\Engine\Docker\ExecOutput;

/**
 * Docker for the journal: it decides what to ask of the Docker Engine API and asks it through the DockerClient.
 *
 * @deprecated
 */
final readonly class DockerService implements DockerServiceContract
{
    use RunsTemporaryContainers;

    public function __construct(private DockerClient $client) {}

    public function buildImage(DockerImage $image): void
    {
        foreach ($this->client->buildImage($image) as $step) {
            if ($step->error !== null) {
                throw ImageBuildFailed::of($image->name(), $step->error);
            }
        }
    }

    public function hasImage(string $name): bool
    {
        return $this->client->hasImage($name);
    }

    public function startContainer(ContainerStart $start): Container
    {
        $container = new Container($this->client->createContainer($start->described()), $start->name);
        $this->assertMountsAsRequested($container, $start->mounts);
        $this->client->startContainer($container->id);

        return $container;
    }

    public function inspectNamed(string $name): ContainerInspection|null
    {
        return $this->client->findContainer($name);
    }

    public function startCreated(string $containerId): void
    {
        $this->client->startContainer($containerId);
    }

    public function isRunning(string $containerId): bool
    {
        $inspection = $this->client->inspectContainer($containerId);

        return $inspection->isRunning();
    }

    public function stopContainer(string $containerId, int $graceSeconds): void
    {
        $this->client->stopContainer($containerId, $graceSeconds);
    }

    public function killContainer(string $containerId): void
    {
        $this->client->killContainer($containerId);
    }

    public function outputOf(string $containerId): string
    {
        return $this->client->containerLogs($containerId);
    }

    public function containers(): array
    {
        return $this->client->listContainers();
    }

    public function recentLogsOf(string $containerId, int $lineLimit): string
    {
        return $this->client->recentLogs($containerId, $lineLimit);
    }

    public function waitForExit(string $containerId, int $seconds): int
    {
        return $this->client->waitForContainer($containerId, $seconds);
    }

    public function exitCodeOf(string $containerId): int|null
    {
        $state = $this->client->inspectContainer($containerId)->state;

        if ($state->isRunning) {
            return null;
        }

        return $state->exitCode;
    }

    public function createExec(string $containerId, ExecStart $start): string
    {
        return $this->client->createExec($containerId, $start);
    }

    /**
     * @throws ExecStreamFailed
     */
    public function streamExec(string $execId): ExecOutput
    {
        return $this->client->attachExec($execId);
    }

    public function runDetachedExec(string $execId): void
    {
        $this->client->startDetachedExec($execId);
    }

    public function execState(string $execId): ExecState
    {
        return $this->client->inspectExec($execId);
    }

    public function removeContainer(string $containerId): void
    {
        $this->client->removeContainer($containerId);
    }

    /**
     * Compares the mounts Docker made with the ones asked for before the container starts; a missing or unexpected one
     * removes the container, so a command never runs with a folder it was not given or without one it was.
     *
     * @param  list<Mount>  $requested
     *
     * @throws MountsRefused
     */
    private function assertMountsAsRequested(Container $container, array $requested): void
    {
        $reported = $this->client->inspectContainer($container->id)->mounts;

        $isEveryRequestedMade = array_all(
            $requested,
            fn (Mount $mount) => array_any($reported, $mount->isReportedAs(...)),
        );

        $isEveryMountReported = count($reported) === count($requested) && $isEveryRequestedMade;

        if (! $isEveryMountReported) {
            $this->removeContainer($container->id);

            throw MountsRefused::forContainer($container->name);
        }
    }

    public function containerUsage(string $containerId): ContainerUsage
    {
        return $this->client->containerUsage($containerId);
    }

    public function machineCapacity(): MachineCapacity
    {
        return $this->client->machineCapacity();
    }
}
