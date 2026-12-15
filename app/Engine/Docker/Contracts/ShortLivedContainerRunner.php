<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use App\Engine\Docker\Dtos\ContainerResult;
use App\Engine\Docker\Dtos\Mount;

/**
 * Runs short-lived containers of an image built from its Dockerfile, and removes each once it ended.
 */
interface ShortLivedContainerRunner
{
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

    /**
     * The same as result, by a container that reaches no network, for work that only reads and writes its own folders.
     *
     * @param  string  $image
     * @param  string  $dockerfile
     * @param  array<string, string>  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    public function resultWithoutNetwork(
        string $image,
        string $dockerfile,
        array $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult;
}
