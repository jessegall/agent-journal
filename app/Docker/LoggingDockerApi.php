<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Contracts\DockerApi;
use App\Docker\Contracts\DockerImage;
use App\Docker\Data\ContainerUsage;
use App\Docker\Data\MachineCapacity;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\ContainerSummary;
use App\Docker\Dtos\ExecStart;
use App\Docker\Dtos\ExecState;
use Closure;
use Illuminate\Log\LogManager;
use Throwable;

/**
 * The Docker API the journal uses: it hands every call to the Docker client and writes each to the docker log channel
 * with how long it took, so the client itself logs nothing. A call that throws leaves only its start.
 */
final readonly class LoggingDockerApi implements DockerApi
{
    public function __construct(private DockerClient $docker, private LogManager $logs) {}

    public function buildImage(DockerImage $image): void
    {
        $this->logged('build image', $image->name(), fn () => $this->docker->buildImage($image));
    }

    public function hasImage(string $name): bool
    {
        return $this->logged('find image', $name, fn () => $this->docker->hasImage($name));
    }

    public function createContainer(ContainerStart $start): string
    {
        return $this->logged('create container', $start->name, fn () => $this->docker->createContainer($start));
    }

    public function startContainer(string $containerId): void
    {
        $this->logged('start container', $containerId, fn () => $this->docker->startContainer($containerId));
    }

    public function inspectContainer(string $containerId): ContainerInspection
    {
        return $this->logged('inspect container', $containerId, fn () => $this->docker->inspectContainer($containerId));
    }

    public function findContainer(string $name): ContainerInspection|null
    {
        return $this->logged('find container', $name, fn () => $this->docker->findContainer($name));
    }

    public function stopContainer(string $containerId): void
    {
        $this->logged('stop container', $containerId, fn () => $this->docker->stopContainer($containerId));
    }

    public function killContainer(string $containerId): void
    {
        $this->logged('kill container', $containerId, fn () => $this->docker->killContainer($containerId));
    }

    public function containerLogs(string $containerId): string
    {
        return $this->logged('read output', $containerId, fn () => $this->docker->containerLogs($containerId));
    }

    /** @return list<ContainerSummary> */
    public function listContainers(): array
    {
        return $this->logged('list containers', 'daemon', $this->docker->listContainers(...));
    }

    public function recentLogs(string $containerId, int $lineLimit): string
    {
        return $this->logged('read logs', $containerId, fn () => $this->docker->recentLogs($containerId, $lineLimit));
    }

    public function waitForContainer(string $containerId, int $seconds): int
    {
        return $this->logged('wait for exit', $containerId, fn () => $this->docker->waitForContainer($containerId, $seconds));
    }

    public function removeContainer(string $containerId): void
    {
        $this->logged('remove container', $containerId, fn () => $this->docker->removeContainer($containerId));
    }

    public function removeStopped(string $containerId): void
    {
        $this->logged('remove stopped container', $containerId, fn () => $this->docker->removeStopped($containerId));
    }

    public function containerUsage(string $containerId): ContainerUsage
    {
        return $this->logged('read container usage', $containerId, fn () => $this->docker->containerUsage($containerId));
    }

    public function machineCapacity(): MachineCapacity
    {
        return $this->logged('read capacity', 'daemon', $this->docker->machineCapacity(...));
    }

    public function daemonId(): string
    {
        return $this->logged('identify daemon', 'docker', $this->docker->daemonId(...));
    }

    public function createExec(string $containerId, ExecStart $start): string
    {
        return $this->logged('create exec', $containerId, fn () => $this->docker->createExec($containerId, $start));
    }

    public function attachExec(string $execId): ExecOutput
    {
        return $this->logged('stream exec', $execId, fn () => $this->docker->attachExec($execId));
    }

    public function startDetachedExec(string $execId): void
    {
        $this->logged('run detached exec', $execId, fn () => $this->docker->startDetachedExec($execId));
    }

    public function inspectExec(string $execId): ExecState
    {
        return $this->logged('inspect exec', $execId, fn () => $this->docker->inspectExec($execId));
    }

    /**
     * @template TReturned
     *
     * @param  Closure(): TReturned  $call
     * @return TReturned
     */
    private function logged(string $operation, string $subject, Closure $call): mixed
    {
        $started = hrtime(true);
        $this->writeLog("{$operation} started", ['subject' => $subject]);
        $returned = $call();

        $this->writeLog("{$operation} done", [
            'subject' => $subject,
            'milliseconds' => intdiv(hrtime(true) - $started, 1_000_000),
        ]);

        return $returned;
    }

    /** @param array<string, int | string> $context */
    private function writeLog(string $message, array $context): void
    {
        try {
            $this->logs->channel('docker')->info($message, $context);
        } catch (Throwable) {
            // Logging does not change the result of a daemon request.
        }
    }
}
