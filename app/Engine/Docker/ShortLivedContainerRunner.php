<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Override;

/**
 * Runs a short-lived container of an image once, with its values and folders, and gives what it printed or what a report
 * reads of it; the image is built from its Dockerfile, a path from the project's root, when it changed.
 */
final readonly class ShortLivedContainerRunner implements Contracts\ShortLivedContainerRunner
{
    /**
     * The seconds between two looks at a container that is followed.
     */
    private const int LOOK_SECONDS = 5;

    public function __construct(private DockerService $docker) {}

    /**
     * How a container of the image ended within the seconds, with the values and mounts: its exit code, none when it
     * still ran at the limit, and what it printed.
     *
     * @param  string  $image
     * @param  string  $dockerfile
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    #[Override]
    public function result(
        string $image,
        string $dockerfile,
        EnvironmentVariableBag $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult {
        $start = ContainerStart::shortLived($image, $environment, $mounts);

        return $this->runStart($dockerfile, $start, $this->resultWithin($secondsLimit));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resultWithoutNetwork(
        string $image,
        string $dockerfile,
        EnvironmentVariableBag $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult {
        $start = ContainerStart::shortLived($image, $environment, $mounts)->withoutNetwork();

        return $this->runStart($dockerfile, $start, $this->resultWithin($secondsLimit));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resultOfStart(ContainerStart $start, int $secondsLimit): ContainerResult
    {
        return $this->docker->withTemporaryContainer(
            $start,
            fn (Container $container): ContainerResult => new ContainerResult(
                $this->exitCodeWithin($container->id, $secondsLimit),
                $this->docker->standardOutputOf($container->id),
            ),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resultOfBuild(string $dockerfile, ContainerStart $start, int $secondsLimit): ContainerResult
    {
        return $this->runStart($dockerfile, $start, $this->detailedResultOf(?, $secondsLimit));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function followedResultOfBuild(
        string $dockerfile,
        ContainerStart $start,
        int $secondsLimit,
        Closure $goesOn,
    ): ContainerResult {
        return $this->runStart($dockerfile, $start, $this->followedEndOf(?, $secondsLimit, $goesOn));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function followedResultOf(ContainerStart $start, int $secondsLimit, Closure $goesOn): ContainerResult
    {
        return $this->docker->withTemporaryContainer($start, $this->followedEndOf(?, $secondsLimit, $goesOn));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function probeImage(ContainerStart $start, int $seconds, Closure $receive): Option
    {
        $probe = $this->probeWithin($seconds, $receive);

        return $this->docker->withTemporaryContainer($start->asProbe(), $probe);
    }

    /**
     * The check that reads how a container ended within the seconds, and hands what it printed to the receiver.
     *
     * @param  int  $seconds
     * @param  Closure(string): void  $receive
     * @return Closure(Container): Option<int>
     */
    private function probeWithin(int $seconds, Closure $receive): Closure
    {
        return $this->checkedExit(?, $seconds, $receive);
    }

    /**
     * The container's exit code within the seconds; a container still running is stopped, and its output is read in
     * every case.
     *
     * @param  Container  $container
     * @param  int  $seconds
     * @param  Closure(string): void  $receive
     * @return Option<int>
     */
    private function checkedExit(Container $container, int $seconds, Closure $receive): Option
    {
        try {
            return $this->exitCodeWithin($container->id, $seconds);
        } finally {
            if ($this->docker->isRunning($container->id)) {
                $this->docker->killContainer($container->id);
            }

            $this->docker->boundedLogs($container->id, $receive);
        }
    }

    /**
     * The report that reads how a container ended within the seconds.
     *
     * @param  int  $secondsLimit
     * @return Closure(Container): ContainerResult
     */
    private function resultWithin(int $secondsLimit): Closure
    {
        return $this->resultOf(?, $secondsLimit);
    }

    /**
     * How the container ended: its exit code, none while it still runs at the limit, and what it printed.
     */
    private function resultOf(Container $container, int $secondsLimit): ContainerResult
    {
        $exitCode = $this->exitCodeWithin($container->id, $secondsLimit);
        $output = $this->docker->outputOf($container->id);

        return new ContainerResult($exitCode, $output);
    }

    /**
     * How the container ended, with its answer and its errors apart and whether it ran out of memory.
     */
    private function detailedResultOf(Container $container, int $secondsLimit): ContainerResult
    {
        $exitCode = $this->exitCodeWithin($container->id, $secondsLimit);
        $output = $this->docker->standardOutputOf($container->id);
        $errors = $this->docker->errorsOf($container->id);

        $isOutOfMemory = $this->docker->inspectNamed($container->name)
            ->filter(static fn (ContainerInspection $inspection): bool => $inspection->state->isOutOfMemory)
            ->isDefined();

        return new ContainerResult($exitCode, $output, new Some($errors), $isOutOfMemory);
    }

    /**
     * How the container ended, looked at every few seconds while the closure lets it go on.
     *
     * @param  Container  $container
     * @param  int  $secondsLimit
     * @param  Closure(string): bool  $goesOn
     * @return ContainerResult
     */
    private function followedEndOf(Container $container, int $secondsLimit, Closure $goesOn): ContainerResult
    {
        $latestEnd = CarbonImmutable::now()->addSeconds($secondsLimit);

        while ($latestEnd->isFuture()) {
            $hasEnded = $this->exitCodeWithin($container->id, self::LOOK_SECONDS)->isDefined();

            if ($hasEnded || ! $goesOn($this->docker->errorsOf($container->id))) {
                break;
            }
        }

        return $this->detailedResultOf($container, 1);
    }

    /**
     * The container's exit code once it ended within the seconds; none when it still runs after a wait that ran out.
     *
     * @param  string  $containerId
     * @param  int  $seconds
     * @return Option<int>
     */
    private function exitCodeWithin(string $containerId, int $seconds): Option
    {
        try {
            return new Some($this->docker->waitForExit($containerId, $seconds));
        } catch (ConnectionException) {
            return $this->docker->exitCodeOf($containerId);
        }
    }

    /**
     * What the report reads of the started container, its image built first when it changed.
     *
     * @template TReport
     *
     * @param  string  $dockerfile
     * @param  ContainerStart  $start
     * @param  Closure(Container): TReport  $report
     * @return TReport
     */
    private function runStart(string $dockerfile, ContainerStart $start, Closure $report): mixed
    {
        $this->docker->buildImage(new DockerImage($start->image, base_path($dockerfile)));

        return $this->docker->withTemporaryContainer($start, $report);
    }
}
