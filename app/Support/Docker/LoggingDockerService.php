<?php

declare(strict_types=1);

namespace App\Support\Docker;

use App\Support\Docker\Contracts\DockerImage;
use App\Support\Docker\Contracts\DockerService as DockerServiceContract;
use App\Support\Docker\Data\Container;
use App\Support\Docker\Data\ContainerStart;
use App\Support\Docker\Data\ExecStart;
use App\Support\Docker\Data\ExecStateData;
use Closure;
use Illuminate\Log\LogManager;

/**
 * The Docker service the journal uses: it hands every call to the Docker service and writes each to the docker log
 * channel with how long it took, so the Docker service itself logs nothing. A call that throws leaves only its start.
 */
final readonly class LoggingDockerService implements DockerServiceContract
{
    public function __construct(private DockerService $docker, private LogManager $logs) {}

    public function buildImage(DockerImage $image): void
    {
        $this->logged('build image', $image->name(), fn () => $this->docker->buildImage($image));
    }

    public function startContainer(ContainerStart $start): Container
    {
        return $this->logged('start container', $start->name, fn () => $this->docker->startContainer($start));
    }

    public function findNamed(string $name): Container|null
    {
        return $this->logged('find container', $name, fn () => $this->docker->findNamed($name));
    }

    public function isRunning(string $containerId): bool
    {
        return $this->logged('read whether running', $containerId, fn () => $this->docker->isRunning($containerId));
    }

    public function stopContainer(string $containerId): void
    {
        $this->logged('stop container', $containerId, fn () => $this->docker->stopContainer($containerId));
    }

    public function outputOf(string $containerId): string
    {
        return $this->logged('read output', $containerId, fn () => $this->docker->outputOf($containerId));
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

    public function execState(string $execId): ExecStateData
    {
        return $this->logged('inspect exec', $execId, fn () => $this->docker->execState($execId));
    }

    /**
     * @template TAnswer
     *
     * @param  Closure(): TAnswer  $call
     * @return TAnswer
     */
    private function logged(string $operation, string $subject, Closure $call): mixed
    {
        $log = $this->logs->channel('docker');
        $started = hrtime(true);
        $log->info("{$operation} started", ['subject' => $subject]);
        $answer = $call();

        $log->info("{$operation} done", [
            'subject' => $subject,
            'milliseconds' => intdiv(hrtime(true) - $started, 1_000_000),
        ]);

        return $answer;
    }
}
