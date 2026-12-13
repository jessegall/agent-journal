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
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\ExecOutput;
use Carbon\CarbonImmutable;
use Closure;
use LogicException;
use Override;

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

    /**
     * Each exec made, by the container it runs in.
     *
     * @var list<array{containerId: string, start: ExecStart}>
     */
    public array $execs = [];

    /**
     * The containers still there, by name, as Docker would report them.
     *
     * @var array<string, ContainerInspection>
     */
    private array $kept = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildImage(DockerImage $image): void
    {
        $this->builtImages[] = $image;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startContainer(ContainerStart $start): Container
    {
        $this->startedContainers[] = $start;

        $id = 'container-'.count($this->startedContainers);

        $this->kept[$start->name] = self::inspectionOf($id, $start);

        return new Container($id, $start->name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stopContainer(string $containerId, int $graceSeconds): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeContainer(string $containerId): void
    {
        $this->removedContainers[] = $containerId;

        $this->kept = array_filter($this->kept, static fn (ContainerInspection $kept): bool => $kept->id !== $containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasImage(string $name): bool
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withTemporaryContainer(ContainerStart $start, Closure $work): mixed
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectNamed(string $name): ContainerInspection|null
    {
        return $this->kept[$name] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startCreated(string $containerId): void
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containers(): array
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recentLogsOf(string $containerId, int $lineLimit): string
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRunning(string $containerId): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function killContainer(string $containerId): void
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $containerId): string
    {
        return $this->output;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitForExit(string $containerId, int $seconds): int
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function exitCodeOf(string $containerId): int|null
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createExec(string $containerId, ExecStart $start): string
    {
        $this->execs[] = [
            'containerId' => $containerId,
            'start' => $start,
        ];

        return 'exec-'.count($this->execs);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function streamExec(string $execId): ExecOutput
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runDetachedExec(string $execId): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function execState(string $execId): ExecState
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containerUsage(string $containerId): ContainerUsageData
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function machineCapacity(): MachineCapacityData
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * The running container a start made, as Docker reports it.
     */
    private static function inspectionOf(string $containerId, ContainerStart $start): ContainerInspection
    {
        $mounts = array_map(self::reportedMountOf(...), $start->mounts);

        $config = [
            'Image' => $start->image,
            'Cmd' => $start->command,
            'WorkingDir' => (string) $start->workingFolder,
            'Labels' => $start->labels,
        ];

        $startedAt = CarbonImmutable::now()->toIso8601ZuluString();

        $state = [
            'Running' => true,
            'ExitCode' => 0,
            'Status' => 'running',
            'StartedAt' => $startedAt,
        ];

        return ContainerInspection::from([
            'Id' => $containerId,
            'State' => $state,
            'Config' => $config,
            'Mounts' => $mounts,
        ]);
    }

    /**
     * A bind mount as Docker reports it.
     *
     * @return array<string, mixed>
     */
    private static function reportedMountOf(Mount $mount): array
    {
        return [
            'Type' => $mount->type->value,
            'Source' => $mount->source,
            'Destination' => $mount->target,
            'RW' => ! $mount->isReadOnly,
        ];
    }

    /**
     * @return LogicException
     */
    private static function notMade(string $call): LogicException
    {
        return new LogicException("A launch makes no {$call} call.");
    }
}
