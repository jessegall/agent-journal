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
use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Docker\Dtos\VolumeRemoval;
use App\Engine\Docker\Dtos\VolumeReservation;
use App\Engine\Docker\Exceptions\ExecStreamFailed;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\MountsRefused;
use App\Engine\Docker\Exceptions\VolumeRefused;
use Carbon\CarbonImmutable;
use Illuminate\Support\Sleep;
use Override;
use PhpOption\Option;

/**
 * Docker for the journal: decides what to request from the Docker Engine API and sends it through the DockerClient.
 */
final readonly class DockerService implements Contracts\DockerService
{
    use RunsTemporaryContainers;

    private const int EXEC_WAIT_MILLISECONDS = 200;

    private const int STILL_RUNNING = -1;

    public function __construct(private DockerClient $client) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildImage(DockerImage $image): void
    {
        foreach ($this->client->buildImage($image) as $step) {
            if ($step->error !== null) {
                throw ImageBuildFailed::of($image->name(), $step->error);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasImage(string $name): bool
    {
        return $this->client->hasImage($name);
    }

    /**
     * {@inheritDoc}
     */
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectNamed(string $name): ContainerInspection|null
    {
        return $this->client->findContainer($name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startCreated(string $containerId): void
    {
        $this->client->startContainer($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRunning(string $containerId): bool
    {
        return $this->client->inspectContainer($containerId)->isRunning();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stopContainer(string $containerId, int $graceSeconds): void
    {
        $this->client->stopContainer($containerId, $graceSeconds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function killContainer(string $containerId): void
    {
        $this->client->killContainer($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $containerId): string
    {
        return $this->client->containerLogs($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containers(): array
    {
        return $this->client->listContainers();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumes(string $installationId): array
    {
        return $this->client->listVolumes($installationId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ensureVolume(VolumeReservation $reservation): VolumeInspection
    {
        $name = $reservation->name();

        $this->client->createVolume($name, $reservation->labels());

        $volume = $this->client->findVolume($name)->getOrThrow(VolumeRefused::notMadeBy($name));

        $reservation->assertMade($volume);

        return $volume;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectVolume(string $name): Option
    {
        return $this->client->findVolume($name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isVolumeInUse(string $name): bool
    {
        return $this->client->hasContainerWithVolume($name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeVolume(VolumeRemoval $removal): void
    {
        foreach ($this->client->findVolume($removal->volume->name) as $found) {
            $removal->assertSame($found);

            $this->client->deleteVolume($found->name);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recentLogsOf(string $containerId, int $lineLimit): string
    {
        return $this->client->recentLogs($containerId, $lineLimit);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitForExit(string $containerId, int $seconds): int
    {
        return $this->client->waitForContainer($containerId, $seconds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function exitCodeOf(string $containerId): int|null
    {
        $state = $this->client->inspectContainer($containerId)->state;

        if ($state->isRunning) {
            return null;
        }

        return $state->exitCode;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createExec(string $containerId, ExecStart $start): string
    {
        return $this->client->createExec($containerId, $start);
    }

    /**
     * @param  string  $execId
     * @return ExecOutput
     *
     * @throws ExecStreamFailed
     */
    #[Override]
    public function streamExec(string $execId): ExecOutput
    {
        return $this->client->attachExec($execId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runDetachedExec(string $execId): void
    {
        $this->client->startDetachedExec($execId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function execState(string $execId): ExecState
    {
        return $this->client->inspectExec($execId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitForExec(string $execId, int $seconds): int
    {
        $deadline = CarbonImmutable::now()->addSeconds($seconds);
        $state = $this->client->inspectExec($execId);

        while (! $state->hasExited() && CarbonImmutable::now()->lessThan($deadline)) {
            Sleep::for(self::EXEC_WAIT_MILLISECONDS)->milliseconds();

            $state = $this->client->inspectExec($execId);
        }

        return $state->exitCode ?? self::STILL_RUNNING;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeContainer(string $containerId): void
    {
        $this->client->removeContainer($containerId);
    }

    /**
     * Compares the mounts Docker made with the ones requested before the container starts. A missing or unexpected
     * mount removes the container, so a command never runs with a folder it was not given or without one it was.
     *
     * @param  Container  $container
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containerUsage(string $containerId): ContainerUsageData
    {
        return $this->client->containerUsage($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function machineCapacity(): MachineCapacityData
    {
        return $this->client->machineCapacity();
    }
}
