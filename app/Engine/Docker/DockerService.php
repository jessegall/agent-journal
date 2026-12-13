<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Concerns\RunsTemporaryContainers;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerInspection;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\ExecStart;
use App\Engine\Docker\Dtos\ExecState;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\Exceptions\ExecStreamFailed;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\MountsRefused;
use Override;

/**
 * Docker for the journal: decides what to request from the Docker Engine API and sends it through the DockerClient.
 */
final readonly class DockerService implements Contracts\DockerService
{
    use RunsTemporaryContainers;

    public function __construct(private DockerClient $client) {}

    #[Override]
    public function buildImage(DockerImage $image): void
    {
        foreach ($this->client->buildImage($image) as $step) {
            if ($step->error !== null) {
                throw ImageBuildFailed::of($image->name(), $step->error);
            }
        }
    }

    #[Override]
    public function hasImage(string $name): bool
    {
        return $this->client->hasImage($name);
    }

    #[Override]
    public function startContainer(ContainerStart $start): Container
    {
        $container = Container::from([
            'id' => $this->client->createContainer($start->withDigestLabel()),
            'name' => $start->name,
        ]);

        $this->assertMountsAsRequested($container, $start->mounts);

        $this->client->startContainer($container->id);

        return $container;
    }

    #[Override]
    public function inspectNamed(string $name): ContainerInspection|null
    {
        return $this->client->findContainer($name);
    }

    #[Override]
    public function startCreated(string $containerId): void
    {
        $this->client->startContainer($containerId);
    }

    #[Override]
    public function isRunning(string $containerId): bool
    {
        return $this->client->inspectContainer($containerId)->isRunning();
    }

    #[Override]
    public function stopContainer(string $containerId, int $graceSeconds): void
    {
        $this->client->stopContainer($containerId, $graceSeconds);
    }

    #[Override]
    public function killContainer(string $containerId): void
    {
        $this->client->killContainer($containerId);
    }

    #[Override]
    public function outputOf(string $containerId): string
    {
        return $this->client->containerLogs($containerId);
    }

    #[Override]
    public function containers(): array
    {
        return $this->client->listContainers();
    }

    #[Override]
    public function recentLogsOf(string $containerId, int $lineLimit): string
    {
        return $this->client->recentLogs($containerId, $lineLimit);
    }

    #[Override]
    public function waitForExit(string $containerId, int $seconds): int
    {
        return $this->client->waitForContainer($containerId, $seconds);
    }

    #[Override]
    public function exitCodeOf(string $containerId): int|null
    {
        $state = $this->client->inspectContainer($containerId)->state;

        if ($state->isRunning) {
            return null;
        }

        return $state->exitCode;
    }

    #[Override]
    public function createExec(string $containerId, ExecStart $start): string
    {
        return $this->client->createExec($containerId, $start);
    }

    /**
     * @return ExecOutput
     *
     * @throws ExecStreamFailed
     */
    #[Override]
    public function streamExec(string $execId): ExecOutput
    {
        return $this->client->attachExec($execId);
    }

    #[Override]
    public function runDetachedExec(string $execId): void
    {
        $this->client->startDetachedExec($execId);
    }

    #[Override]
    public function execState(string $execId): ExecState
    {
        return $this->client->inspectExec($execId);
    }

    #[Override]
    public function removeContainer(string $containerId): void
    {
        $this->client->removeContainer($containerId);
    }

    /**
     * Compares the mounts Docker made with the ones requested before the container starts. A missing or unexpected
     * mount removes the container, so a command never runs with a folder it was not given or without one it was.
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

    #[Override]
    public function containerUsage(string $containerId): ContainerUsageData
    {
        return $this->client->containerUsage($containerId);
    }

    #[Override]
    public function machineCapacity(): MachineCapacityData
    {
        return $this->client->machineCapacity();
    }
}
