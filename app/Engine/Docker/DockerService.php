<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Concerns\RunsTemporaryContainers;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\DockerUsage;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\ExecState;
use App\Engine\Docker\Dto\ImageMachine;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Exceptions\ExecStreamFailed;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\MountsRefused;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Http\ExecutionLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Collection;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Docker for the journal: decides what to request from the Docker Engine API and sends it through the DockerClient.
 */
final readonly class DockerService implements Contracts\DockerService
{
    use RunsTemporaryContainers;

    /**
     * The longest a build without a deadline of its own may take: a first build downloads its base image and packages.
     */
    private const int BUILD_SECONDS_LIMIT = 900;

    public function __construct(
        private DockerClient $client,
        private ImageBuildLog $builds,
        private LoggerInterface $log,
        private BuildCacheCeiling $ceiling,
        private InstallationId $installation,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildImage(DockerImage $image): void
    {
        $replacedImage = $this->client->inspectImage($image->name());

        if ($this->builds->isCurrent($image, $replacedImage)) {
            return;
        }

        $deadline = CarbonImmutable::now()->addSeconds(self::BUILD_SECONDS_LIMIT);

        try {
            ExecutionLimit::during(
                self::BUILD_SECONDS_LIMIT,
                fn () => $this->buildWithOutput($image, $deadline, self::discard(...)),
            );
        } catch (ImageBuildFailed $failure) {
            $this->log->error($failure->getMessage());

            throw $failure;
        }

        foreach ($replacedImage as $replaced) {
            $this->client->removeNamelessImage($replaced->id);
        }

        foreach ($this->client->inspectImage($image->name()) as $built) {
            $this->builds->note($image, $built);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildWithOutput(DockerImage $image, CarbonImmutable $deadline, Closure $receive): void
    {
        try {
            $isComplete = $this->runBuild($image, $deadline, $receive);

            if (! $this->isBuilt($image, $isComplete)) {
                throw ImageBuildFailed::unfinished($image->name());
            }
        } finally {
            // A build that failed leaves cache too; what clearing it meets never takes the place of that failure.
            rescue($this->trimBuildCache(...));
        }
    }

    /**
     * Trims the build cache to its ceiling, once that is known.
     */
    private function trimBuildCache(): void
    {
        foreach ($this->ceiling->bytes() as $bytes) {
            $this->client->pruneBuildCache($bytes);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileOf(string $containerId, string $path): Option
    {
        return $this->client->readFile($containerId, $path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function images(): array
    {
        return $this->client->listImages();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pruneBuildCache(int $keepBytes): int
    {
        return $this->client->pruneBuildCache($keepBytes);
    }

    /**
     * Builds the image and hands on what the build prints; whether Docker reported that the build was complete.
     *
     * @param  DockerImage  $image
     * @param  CarbonImmutable  $deadline
     * @param  Closure(string...): void  $receive
     * @return bool
     */
    private function runBuild(DockerImage $image, CarbonImmutable $deadline, Closure $receive): bool
    {
        $isComplete = false;

        $steps = $this->client->buildSteps($image, $deadline, static fn () => $receive());

        foreach ($steps as $step) {
            $step->assertSucceeded($image);

            if ($step->stream->isDefined()) {
                $receive($step->stream->get());
            }

            $isComplete = $isComplete || $step->isCompletion();
        }

        return $isComplete;
    }

    /**
     * Whether the image and all it needs stand on the Docker host.
     */
    private function isBuilt(DockerImage $image, bool $isComplete): bool
    {
        return $isComplete && $this->client->inspectImage($image->name())->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectImage(string $reference): Option
    {
        return $this->client->inspectImage($reference);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeImageTag(string $tag): void
    {
        $this->client->removeImageTag($tag);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imagesOf(string $repository): array
    {
        return $this->client->imagesOf($repository);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imageMachine(): ImageMachine
    {
        // Docker stays on its machine as long as this service lives, which is one request or job.
        return once(fn (): ImageMachine => $this->client->imageMachine());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function boundedLogs(string $containerId, Closure $receive): void
    {
        $receive($this->client->containerLogs($containerId));
    }

    /**
     * Drops what a build printed, for a build nobody reads the output of.
     */
    private static function discard(): void {}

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
    public function fetchImage(string $reference, int $seconds): void
    {
        if (! $this->client->hasImage($reference)) {
            ExecutionLimit::during($seconds, fn () => $this->client->fetchImage($reference, $seconds));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startContainer(ContainerStart $start): Container
    {
        $mark = VolumeLabel::markOf($this->installation->value());
        $marked = $start->withDigestLabel()->withLabels($mark);
        $container = new Container($this->client->createContainer($marked), $start->name);

        $this->assertMountsAsRequested($container, $start->mounts);

        $this->client->startContainer($container->id);

        return $container;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withCreatedContainer(ContainerStart $start, Closure $work): mixed
    {
        $id = $this->client->createContainer($start->asTemporary()->withDigestLabel());

        try {
            return $work($id);
        } finally {
            $this->removeContainer($id);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectNamed(string $name): Option
    {
        return $this->client->findContainer($name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function archiveOf(string $containerId, string $path): Option
    {
        return $this->client->containerArchive($containerId, $path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entryOf(string $containerId, string $path): Option
    {
        return $this->client->containerArchiveEntry($containerId, $path);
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
    public function standardOutputOf(string $containerId): string
    {
        return $this->client->containerStandardOutput($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function errorsOf(string $containerId): string
    {
        return $this->client->containerErrors($containerId);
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
    public function volumesOfOthers(string $installationId): array
    {
        return Collection::make($this->client->listLabelledVolumes())
            ->reject(static fn (VolumeInspection $volume): bool => $volume->isOfInstallation($installationId))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function usage(): DockerUsage
    {
        return $this->client->usage();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumeSizes(): array
    {
        return $this->client->volumeSizes();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumesNamed(string $prefix): array
    {
        $named = array_filter(
            $this->client->listVolumesWithName($prefix),
            static fn (VolumeInspection $volume): bool => str_starts_with($volume->name, $prefix),
        );

        return array_values($named);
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
        return ExecutionLimit::during($seconds, fn (): int => $this->client->waitForContainer($containerId, $seconds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function exitCodeOf(string $containerId): Option
    {
        $state = $this->client->inspectContainer($containerId)->state;

        if ($state->isRunning) {
            return new None();
        }

        return new Some($state->exitCode);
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
        $reported = $this->client->inspectContainer($container->id)->reportedMounts();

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
    public function programCountOf(string $containerId, string $leftOut): int
    {
        return $this->client->programCountOf($containerId, $leftOut);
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
