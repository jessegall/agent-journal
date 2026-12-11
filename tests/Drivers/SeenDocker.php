<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerInspection;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\ExecStart;
use App\Engine\Docker\Dtos\ExecState;
use App\Engine\Docker\ExecOutput;
use Closure;
use LogicException;

/**
 * A Docker that keeps the images it was asked to build and the containers it was asked to start, for a test that checks
 * what a start asks of Docker; its containers print a recorded output and have exited, and every other call fails.
 */
final class SeenDocker implements DockerService
{
    /**
     * What every container printed, played from a recording; its program has exited.
     */
    public string $output = '';

    /**
     * @var list<DockerImage>
     */
    public array $builtImages = [];

    /**
     * @var list<ContainerStart>
     */
    public array $startedContainers = [];

    /**
     * @var list<string>
     */
    public array $removedContainers = [];

    public function buildImage(DockerImage $image): void
    {
        $this->builtImages[] = $image;
    }

    public function startContainer(ContainerStart $start): Container
    {
        $this->startedContainers[] = $start;

        return new Container('container-'.count($this->startedContainers), $start->name);
    }

    public function stopContainer(string $containerId, int $graceSeconds): void {}

    public function removeContainer(string $containerId): void
    {
        $this->removedContainers[] = $containerId;
    }

    public function hasImage(string $name): bool
    {
        throw self::notMade(__FUNCTION__);
    }

    public function withTemporaryContainer(ContainerStart $start, Closure $work): mixed
    {
        throw self::notMade(__FUNCTION__);
    }

    public function inspectNamed(string $name): ContainerInspection|null
    {
        throw self::notMade(__FUNCTION__);
    }

    public function startCreated(string $containerId): void
    {
        throw self::notMade(__FUNCTION__);
    }

    public function containers(): array
    {
        throw self::notMade(__FUNCTION__);
    }

    public function recentLogsOf(string $containerId, int $lineLimit): string
    {
        throw self::notMade(__FUNCTION__);
    }

    public function isRunning(string $containerId): bool
    {
        return false;
    }

    public function killContainer(string $containerId): void
    {
        throw self::notMade(__FUNCTION__);
    }

    public function outputOf(string $containerId): string
    {
        return $this->output;
    }

    public function waitForExit(string $containerId, int $seconds): int
    {
        throw self::notMade(__FUNCTION__);
    }

    public function exitCodeOf(string $containerId): int|null
    {
        throw self::notMade(__FUNCTION__);
    }

    public function createExec(string $containerId, ExecStart $start): string
    {
        throw self::notMade(__FUNCTION__);
    }

    public function streamExec(string $execId): ExecOutput
    {
        throw self::notMade(__FUNCTION__);
    }

    public function runDetachedExec(string $execId): void
    {
        throw self::notMade(__FUNCTION__);
    }

    public function execState(string $execId): ExecState
    {
        throw self::notMade(__FUNCTION__);
    }

    public function containerUsage(string $containerId): ContainerUsageData
    {
        throw self::notMade(__FUNCTION__);
    }

    public function machineCapacity(): MachineCapacityData
    {
        throw self::notMade(__FUNCTION__);
    }

    private static function notMade(string $call): LogicException
    {
        return new LogicException("A launch makes no {$call} call.");
    }
}
