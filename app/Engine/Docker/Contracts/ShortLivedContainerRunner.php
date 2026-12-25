<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Options\Option;
use Closure;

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
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    public function result(
        string $image,
        string $dockerfile,
        EnvironmentVariableBag $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult;

    /**
     * The same as result, by a container that reaches no network, for work that only reads and writes its own folders.
     *
     * @param  string  $image
     * @param  string  $dockerfile
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    public function resultWithoutNetwork(
        string $image,
        string $dockerfile,
        EnvironmentVariableBag $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult;

    /**
     * How a container of an image Docker already holds ended within the seconds, with only its answer as the output: an
     * error it prints is never read as one.
     */
    public function answerOfStart(ContainerStart $start, int $secondsLimit): ContainerResult;

    /**
     * How a container ended within the seconds, with its answer, the errors it printed apart and whether it ran out of
     * memory; its image is built first from its Dockerfile, a path from the project's root, when it changed.
     */
    public function resultOfBuild(string $dockerfile, ContainerStart $start, int $secondsLimit): ContainerResult;

    /**
     * The same as resultOfBuild for a container that takes minutes: every few seconds the closure is given what it printed
     * as errors so far, and says whether it goes on. One that does not is stopped, and has no exit code.
     *
     * @param  string  $dockerfile
     * @param  ContainerStart  $start
     * @param  int  $secondsLimit
     * @param  Closure(string): bool  $goesOn
     * @return ContainerResult
     */
    public function followedResultOfBuild(
        string $dockerfile,
        ContainerStart $start,
        int $secondsLimit,
        Closure $goesOn,
    ): ContainerResult;

    /**
     * The same as followedResultOfBuild for a container of an image Docker already holds.
     *
     * @param  ContainerStart  $start
     * @param  int  $secondsLimit
     * @param  Closure(string): bool  $goesOn
     * @return ContainerResult
     */
    public function followedResultOf(ContainerStart $start, int $secondsLimit, Closure $goesOn): ContainerResult;

    /**
     * Runs a check in a container of an image Docker already holds, without network and with its logs bounded: its exit
     * code, none when it still ran at the limit; what it printed goes to the receiver, also when it timed out.
     *
     * @param  ContainerStart  $start
     * @param  int  $seconds
     * @param  Closure(string): void  $receive
     * @return Option<int>
     */
    public function probeImage(ContainerStart $start, int $seconds, Closure $receive): Option;
}
