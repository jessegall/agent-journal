<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Concerns\RunsTemporaryContainers;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dto\DockerUsage;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\ExecState;
use App\Engine\Docker\Dto\ImageMachine;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Log\LogManager;
use Override;

/**
 * The Docker service the journal uses: it passes every call on and writes each to the docker log channel with its
 * duration.
 */
#[Scoped]
final readonly class LoggingDockerService implements Contracts\DockerService
{
    use RunsTemporaryContainers;

    public function __construct(private DockerService $docker, private LogManager $logs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildImage(DockerImage $image): void
    {
        $this->logged('build image', $image->name(), fn () => $this->docker->buildImage($image));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildWithOutput(DockerImage $image, CarbonImmutable $deadline, Closure $receive): void
    {
        $this->logged(
            'build image',
            $image->name(),
            fn () => $this->docker->buildWithOutput($image, $deadline, $receive),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectImage(string $reference): Option
    {
        return $this->logged('inspect image', $reference, fn (): Option => $this->docker->inspectImage($reference));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileOf(string $containerId, string $path): Option
    {
        return $this->logged('read file', $containerId, fn (): Option => $this->docker->fileOf($containerId, $path));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function images(): array
    {
        return $this->logged('list images', 'daemon', fn (): array => $this->docker->images());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pruneBuildCache(int $keepBytes): int
    {
        return $this->logged('prune build cache', (string) $keepBytes, fn (): int => $this->docker->pruneBuildCache($keepBytes));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeImageTag(string $tag): void
    {
        $this->logged('remove image tag', $tag, fn () => $this->docker->removeImageTag($tag));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imagesOf(string $repository): array
    {
        return $this->logged('list images', $repository, fn (): array => $this->docker->imagesOf($repository));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imageMachine(): ImageMachine
    {
        return $this->docker->imageMachine();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function boundedLogs(string $containerId, Closure $receive): void
    {
        $this->logged('read logs', $containerId, fn () => $this->docker->boundedLogs($containerId, $receive));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasImage(string $name): bool
    {
        return $this->logged('find image', $name, fn () => $this->docker->hasImage($name));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fetchImage(string $reference, int $seconds): void
    {
        $this->logged('fetch image', $reference, fn () => $this->docker->fetchImage($reference, $seconds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startContainer(ContainerStart $start): Container
    {
        return $this->logged('start container', $start->name, fn () => $this->docker->startContainer($start));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function archiveOf(string $containerId, string $path): Option
    {
        return $this->logged('read files', $containerId, fn (): Option => $this->docker->archiveOf($containerId, $path));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entryOf(string $containerId, string $path): Option
    {
        return $this->logged('read folder', $containerId, fn (): Option => $this->docker->entryOf($containerId, $path));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withCreatedContainer(ContainerStart $start, Closure $work): mixed
    {
        return $this->logged(
            'make container',
            $start->name,
            fn (): mixed => $this->docker->withCreatedContainer($start, $work),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectNamed(string $name): Option
    {
        return $this->logged('find container', $name, fn (): Option => $this->docker->inspectNamed($name));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startCreated(string $containerId): void
    {
        $this->logged('start created container', $containerId, fn () => $this->docker->startCreated($containerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRunning(string $containerId): bool
    {
        return $this->logged('read whether running', $containerId, fn () => $this->docker->isRunning($containerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stopContainer(string $containerId, int $graceSeconds): void
    {
        $this->logged('stop container', $containerId, $this->stopOf($containerId, $graceSeconds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function killContainer(string $containerId): void
    {
        $this->logged('kill container', $containerId, fn () => $this->docker->killContainer($containerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $containerId): string
    {
        return $this->logged('read output', $containerId, fn () => $this->docker->outputOf($containerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function standardOutputOf(string $containerId): string
    {
        return $this->logged('read output', $containerId, fn () => $this->docker->standardOutputOf($containerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function errorsOf(string $containerId): string
    {
        return $this->logged('read errors', $containerId, fn () => $this->docker->errorsOf($containerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containers(): array
    {
        return $this->logged('list containers', 'daemon', fn () => $this->docker->containers());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumes(string $installationId): array
    {
        return $this->logged('list volumes', 'daemon', fn () => $this->docker->volumes($installationId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumesOfOthers(string $installationId): array
    {
        return $this->logged('list volumes', 'daemon', fn () => $this->docker->volumesOfOthers($installationId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function usage(): DockerUsage
    {
        return $this->logged('measure usage', 'daemon', $this->docker->usage(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumeSizes(): array
    {
        return $this->logged('measure volumes', 'daemon', $this->docker->volumeSizes(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumesNamed(string $prefix): array
    {
        return $this->logged('list volumes', 'daemon', fn () => $this->docker->volumesNamed($prefix));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ensureVolume(VolumeReservation $reservation): VolumeInspection
    {
        return $this->logged('ensure volume', $reservation->name(), fn () => $this->docker->ensureVolume($reservation));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeVolume(VolumeRemoval $removal): void
    {
        $this->logged('remove volume', $removal->volume->name, fn () => $this->docker->removeVolume($removal));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectVolume(string $name): Option
    {
        return $this->logged('inspect volume', $name, fn () => $this->docker->inspectVolume($name));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isVolumeInUse(string $name): bool
    {
        return $this->logged('find containers of volume', $name, fn () => $this->docker->isVolumeInUse($name));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recentLogsOf(string $containerId, int $lineLimit): string
    {
        return $this->logged('read logs', $containerId, fn () => $this->docker->recentLogsOf($containerId, $lineLimit));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitForExit(string $containerId, int $seconds): int
    {
        return $this->logged(
            'wait for exit',
            $containerId,
            fn () => $this->docker->waitForExit($containerId, $seconds),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function exitCodeOf(string $containerId): Option
    {
        return $this->logged('read exit code', $containerId, fn (): Option => $this->docker->exitCodeOf($containerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeContainer(string $containerId): void
    {
        $this->logged('remove container', $containerId, fn () => $this->docker->removeContainer($containerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createExec(string $containerId, ExecStart $start): string
    {
        return $this->logged('create exec', $containerId, fn () => $this->docker->createExec($containerId, $start));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function streamExec(string $execId): ExecOutput
    {
        return $this->logged('stream exec', $execId, fn () => $this->docker->streamExec($execId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runDetachedExec(string $execId): void
    {
        $this->logged('run detached exec', $execId, fn () => $this->docker->runDetachedExec($execId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function execState(string $execId): ExecState
    {
        return $this->logged('inspect exec', $execId, fn () => $this->docker->execState($execId));
    }

    /**
     * The stop of the container with the grace, as the logged call runs it.
     *
     * @param  string  $containerId
     * @param  int  $graceSeconds
     * @return Closure(): void
     */
    private function stopOf(string $containerId, int $graceSeconds): Closure
    {
        return fn () => $this->docker->stopContainer($containerId, $graceSeconds);
    }

    /**
     * Runs the call, logging when it starts and when it is done.
     *
     * @template TReturned
     *
     * @param  string  $operation
     * @param  string  $subject
     * @param  Closure(): TReturned  $call
     * @return TReturned
     */
    private function logged(string $operation, string $subject, Closure $call): mixed
    {
        $log = $this->logs->channel('docker');
        $started = hrtime(true);

        $log->info("{$operation} started", ['subject' => $subject]);

        $returned = $call();

        $log->info("{$operation} done", [
            'subject' => $subject,
            'milliseconds' => intdiv(hrtime(true) - $started, 1_000_000),
        ]);

        return $returned;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function programCountOf(string $containerId, string $leftOut): int
    {
        return $this->docker->programCountOf($containerId, $leftOut);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containerUsage(string $containerId): ContainerUsageData
    {
        return $this->docker->containerUsage($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function machineCapacity(): MachineCapacityData
    {
        return $this->docker->machineCapacity();
    }
}
