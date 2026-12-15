<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerResult;
use App\Engine\Docker\Dtos\Mount;
use Closure;

/**
 * Runs short-lived containers of an image built from its Dockerfile, and removes each once it ended.
 */
interface ShortLivedContainerRunner
{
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
    public function run(string $image, string $dockerfile, array $environment, array $mounts, Closure $report): mixed;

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
    public function printed(
        string $image,
        string $dockerfile,
        array $environment,
        array $mounts,
        int $secondsLimit,
    ): string;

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
    public function printedWithoutNetwork(
        string $image,
        string $dockerfile,
        array $environment,
        array $mounts,
        int $secondsLimit,
    ): string;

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
    public function result(
        string $image,
        string $dockerfile,
        array $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult;
}
