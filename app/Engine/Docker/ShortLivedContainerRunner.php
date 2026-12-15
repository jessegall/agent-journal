<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerResult;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Docker\Dtos\Mount;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Runs a short-lived container of an image once, with its values and folders, and gives what it printed or what a report
 * reads of it; the image is built from its Dockerfile, a path from the project's root, when it changed.
 */
final readonly class ShortLivedContainerRunner implements Contracts\ShortLivedContainerRunner
{
    public function __construct(private DockerService $docker) {}

    /**
     * What the report reads of the container, which is removed afterwards.
     *
     * @template TReport
     *
     * @param  string  $image
     * @param  string  $dockerfile
     * @param  array<string, string>  $environment
     * @param  list<Mount>  $mounts
     * @param  Closure(Container): TReport  $report
     * @return TReport
     */
    #[Override]
    public function run(string $image, string $dockerfile, array $environment, array $mounts, Closure $report): mixed
    {
        $start = ContainerStart::shortLived($image, $environment, $mounts);

        return $this->runStart($dockerfile, $start, $report);
    }

    /**
     * What the container printed once it ended, waiting at most the seconds for it.
     *
     * @param  string  $image
     * @param  string  $dockerfile
     * @param  array<string, string>  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return string
     */
    #[Override]
    public function printed(
        string $image,
        string $dockerfile,
        array $environment,
        array $mounts,
        int $secondsLimit,
    ): string {
        $start = ContainerStart::shortLived($image, $environment, $mounts);

        return $this->printedFrom($dockerfile, $start, $secondsLimit);
    }

    /**
     * The same as printed, by a container that reaches no network, for work that only reads and writes its own folders.
     *
     * @param  string  $image
     * @param  string  $dockerfile
     * @param  array<string, string>  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return string
     */
    #[Override]
    public function printedWithoutNetwork(
        string $image,
        string $dockerfile,
        array $environment,
        array $mounts,
        int $secondsLimit,
    ): string {
        $start = ContainerStart::shortLived($image, $environment, $mounts)->withoutNetwork();

        return $this->printedFrom($dockerfile, $start, $secondsLimit);
    }

    /**
     * How a container of the image ended within the seconds, with the values and mounts: its exit code, none when it
     * still ran at the limit, and what it printed.
     *
     * @param  string  $image
     * @param  string  $dockerfile
     * @param  array<string, string>  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    #[Override]
    public function result(
        string $image,
        string $dockerfile,
        array $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult {
        $start = ContainerStart::shortLived($image, $environment, $mounts);

        return $this->runStart($dockerfile, $start, $this->resultWithin($secondsLimit));
    }

    /**
     * What the started container printed once it ended or the seconds passed.
     */
    private function printedFrom(string $dockerfile, ContainerStart $start, int $secondsLimit): string
    {
        return $this->runStart($dockerfile, $start, $this->printedWithin($secondsLimit));
    }

    /**
     * The report that waits at most the seconds for a container and gives what it printed.
     *
     * @param  int  $secondsLimit
     * @return Closure(Container): string
     */
    private function printedWithin(int $secondsLimit): Closure
    {
        return fn (Container $container): string => $this->printedBy($container, $secondsLimit);
    }

    /**
     * What the container printed, once it ended or the seconds passed.
     */
    private function printedBy(Container $container, int $secondsLimit): string
    {
        $this->docker->waitForExit($container->id, $secondsLimit);

        return $this->docker->outputOf($container->id);
    }

    /**
     * The report that reads how a container ended within the seconds.
     *
     * @param  int  $secondsLimit
     * @return Closure(Container): ContainerResult
     */
    private function resultWithin(int $secondsLimit): Closure
    {
        return fn (Container $container): ContainerResult => $this->resultOf($container, $secondsLimit);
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
            return Option::fromValue($this->docker->exitCodeOf($containerId));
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
