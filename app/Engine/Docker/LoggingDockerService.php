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
use Closure;
use Illuminate\Log\LogManager;
use App\Engine\Docker\DockerService;
use App\Engine\Docker\ExecOutput;

/**
 * The Docker service the journal uses: it hands every call to the Docker service and writes each to the docker log
 * channel with how long it took, so the Docker service itself logs nothing. A call that throws leaves only its start.
 *
 * @deprecated
 */
final readonly class LoggingDockerService implements DockerServiceContract
{
    use RunsTemporaryContainers;

    public function __construct(private DockerService $docker, private LogManager $logs) {}

    public function buildImage(DockerImage $image): void
    {
        $this->logged('build image', $image->name(), fn () => $this->docker->buildImage($image));
    }

    public function hasImage(string $name): bool
    {
        return $this->logged('find image', $name, fn () => $this->docker->hasImage($name));
    }

    public function startContainer(ContainerStart $start): Container
    {
        return $this->logged('start container', $start->name, fn () => $this->docker->startContainer($start));
    }

    public function inspectNamed(string $name): ContainerInspection|null
    {
        return $this->logged('find container', $name, fn () => $this->docker->inspectNamed($name));
    }

    public function startCreated(string $containerId): void
    {
        $this->logged('start created container', $containerId, fn () => $this->docker->startCreated($containerId));
    }

    public function isRunning(string $containerId): bool
    {
        return $this->logged('read whether running', $containerId, fn () => $this->docker->isRunning($containerId));
    }

    public function stopContainer(string $containerId, int $graceSeconds): void
    {
        $this->logged('stop container', $containerId, $this->stopOf($containerId, $graceSeconds));
    }

    public function killContainer(string $containerId): void
    {
        $this->logged('kill container', $containerId, fn () => $this->docker->killContainer($containerId));
    }

    public function outputOf(string $containerId): string
    {
        return $this->logged('read output', $containerId, fn () => $this->docker->outputOf($containerId));
    }

    public function containers(): array
    {
        return $this->logged('list containers', 'daemon', fn () => $this->docker->containers());
    }

    public function recentLogsOf(string $containerId, int $lineLimit): string
    {
        return $this->logged('read logs', $containerId, fn () => $this->docker->recentLogsOf($containerId, $lineLimit));
    }

    public function waitForExit(string $containerId, int $seconds): int
    {
        return $this->logged('wait for exit', $containerId, fn () => $this->docker->waitForExit($containerId, $seconds));
    }

    public function exitCodeOf(string $containerId): int|null
    {
        return $this->logged('read exit code', $containerId, fn () => $this->docker->exitCodeOf($containerId));
    }

    public function removeContainer(string $containerId): void
    {
        $this->logged('remove container', $containerId, fn () => $this->docker->removeContainer($containerId));
    }

    public function createExec(string $containerId, ExecStart $start): string
    {
        return $this->logged('create exec', $containerId, fn () => $this->docker->createExec($containerId, $start));
    }

    public function streamExec(string $execId): ExecOutput
    {
        return $this->logged('stream exec', $execId, fn () => $this->docker->streamExec($execId));
    }

    public function runDetachedExec(string $execId): void
    {
        $this->logged('run detached exec', $execId, fn () => $this->docker->runDetachedExec($execId));
    }

    public function execState(string $execId): ExecState
    {
        return $this->logged('inspect exec', $execId, fn () => $this->docker->execState($execId));
    }

    /**
     * The stop of the container with the grace, as the logged call runs it.
     *
     * @return Closure(): void
     */
    private function stopOf(string $containerId, int $graceSeconds): Closure
    {
        return fn () => $this->docker->stopContainer($containerId, $graceSeconds);
    }

    /**
     * @template TReturned
     *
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

    public function containerUsage(string $containerId): ContainerUsage
    {
        return $this->docker->containerUsage($containerId);
    }

    public function machineCapacity(): MachineCapacity
    {
        return $this->docker->machineCapacity();
    }
}
