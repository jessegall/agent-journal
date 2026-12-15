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
     * {@inheritDoc}
     */
    #[Override]
    public function resultWithoutNetwork(
        string $image,
        string $dockerfile,
        array $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult {
        $start = ContainerStart::shortLived($image, $environment, $mounts)->withoutNetwork();

        return $this->runStart($dockerfile, $start, $this->resultWithin($secondsLimit));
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

        return ContainerResult::from(['exitCode' => $exitCode, 'output' => $output]);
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
